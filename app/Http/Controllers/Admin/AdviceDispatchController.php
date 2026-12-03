<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AppBaseController;
use App\Models\Admin\Advice;
use App\Models\Admin\Transaction;
use App\Models\AdviceSend;
use App\Services\AdviceDocument;
use App\Support\AdviceSettings;
use App\Support\SendingPin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Emails bank advice to the bank. The PDF is always built here from the saved advice, so what the
 * bank receives can't be altered in the browser. Every send is recorded with the file's fingerprint.
 */
class AdviceDispatchController extends AppBaseController
{
    /** The PDF exactly as it would be sent now (a draft banner shows until both have signed). */
    public function preview($id)
    {
        $advice = Advice::with(['bank', 'branch', 'bank_account'])->findOrFail($id);
        $document = AdviceDocument::pdf($advice, Auth::user());

        return response($document['bytes'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $this->filename($advice) . '"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Who will receive the email, and whether it was sent before (for the confirmation window). */
    public function recipients($id)
    {
        $advice = Advice::with(['branch', 'sends.user'])->findOrFail($id);

        return response()->json([
            'to' => $this->bankContacts($advice),
            'copy' => AdviceSettings::copyTo(),
            'code' => AdviceDocument::isApproved($advice) ? AdviceDocument::verificationCode($advice) : null,
            'pin' => SendingPin::status(Auth::user()),
            'sends' => $advice->sends->map(function (AdviceSend $s) {
                return ['at' => $s->created_at->format('j M Y, H:i'), 'by' => optional($s->user)->name, 'to' => $s->recipients];
            }),
        ]);
    }

    public function send(Request $request)
    {
        $request->validate([
            'advice_id' => 'required|integer',
            'pin' => 'required|string',
        ], ['pin.required' => 'Enter your 4-digit sending PIN.']);

        $user = Auth::user();
        if (!SendingPin::canSend($user)) {
            return response()->json(['message' => 'Only the Chief Cashier or the administrator can send advice to a bank.'], 403);
        }
        if ($problem = SendingPin::check($user, (string) $request->input('pin'))) {
            return response()->json(['message' => $problem, 'field' => 'pin', 'pin' => SendingPin::status($user->fresh())], 422);
        }

        $advice = Advice::with(['bank', 'branch', 'bank_account', 'sends'])->findOrFail($request->input('advice_id'));
        if ($advice->is_online !== 'NO') {
            return response()->json(['message' => 'Online advice is not emailed to the bank.'], 422);
        }
        if (!AdviceDocument::isApproved($advice)) {
            return response()->json(['message' => 'Both the Chief Cashier and Finance must sign this advice before it can be sent.'], 422);
        }
        $to = $this->bankContacts($advice);
        if (!$to) {
            return response()->json(['message' => 'No email contacts are saved for ' . optional($advice->branch)->name . '. Ask the administrator to add them under Banks & branches.'], 422);
        }
        $last = $advice->sends->first();
        if ($last && !$request->boolean('resend')) {
            return response()->json([
                'message' => 'This advice was already sent on ' . $last->created_at->format('j M Y \a\t H:i') . ' to ' . implode(', ', $last->recipients) . '.',
                'already_sent' => true,
            ], 409);
        }

        $document = AdviceDocument::pdf($advice, $user);
        $copy = array_values(array_diff(AdviceSettings::copyTo(), $to));
        $path = 'advices/' . $advice->id . '/' . now()->format('Ymd-His') . '-' . substr($document['hash'], 0, 12) . '.pdf';
        Storage::disk('local')->put($path, $document['bytes']);

        try {
            Mail::send('emails.advice_bank', [
                'advice' => $advice,
                'summary' => AdviceDocument::summary($advice),
                'code' => AdviceDocument::verificationCode($advice),
                'verifyUrl' => AdviceDocument::verifyUrl(AdviceDocument::verificationCode($advice)),
                'hash' => $document['hash'],
                'sender' => $user,
            ], function ($message) use ($to, $copy, $advice, $document) {
                $message->to($to)->subject('Seed Production Division bank advice ' . $advice->reference);
                if ($copy) {
                    $message->cc($copy);
                }
                $message->attachData($document['bytes'], $this->filename($advice), ['mime' => 'application/pdf']);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            report($e);
            return response()->json(['message' => 'The email could not be sent: ' . $e->getMessage()], 502);
        }

        DB::transaction(function () use ($advice, $user, $to, $copy, $document, $path) {
            AdviceSend::create([
                'advice_id' => $advice->id,
                'user_id' => $user->id,
                'recipients' => $to,
                'copied_to' => $copy,
                'document_hash' => $document['hash'],
                'file_path' => $path,
            ]);
            Transaction::where('advice_created_at', $advice->getRawOriginal('created_at'))
                ->where('status', 'ADVICE_GENERATED')
                ->where('ad_ref', $advice->reference)
                ->get()
                ->each(function ($t) {
                    $t->status = 'ADVICE_SENT';
                    $t->save();
                });
        });

        return response()->json(['success' => 'Bank advice emailed to ' . implode(', ', $to) . '.']);
    }

    /** The exact file that was emailed, for records and disputes. */
    public function download($id, $sendId)
    {
        $send = AdviceSend::where('advice_id', $id)->findOrFail($sendId);
        abort_unless(Storage::disk('local')->exists($send->file_path), 404);

        return Storage::disk('local')->download($send->file_path, $this->filename($send->advice, $send->created_at->format('Ymd-His')));
    }

    /** Contacts for this bank at this branch. Branches are shared between banks, so another bank's staff must never get it. */
    private function bankContacts(Advice $advice): array
    {
        if (!$advice->branch) {
            return [];
        }
        $emails = $advice->branch->contacts()
            ->where(function ($q) use ($advice) { $q->where('bank_id', $advice->bank_id)->orWhereNull('bank_id'); })
            ->pluck('email')->all();

        return AdviceSettings::emails(implode("\n", $emails));
    }

    private function filename(Advice $advice, ?string $suffix = null): string
    {
        $ref = preg_replace('/[^A-Za-z0-9-]+/', '-', $advice->reference ?: 'advice-' . $advice->id);

        return 'SPD-bank-advice-' . trim($ref, '-') . ($suffix ? '-' . $suffix : '') . '.pdf';
    }
}
