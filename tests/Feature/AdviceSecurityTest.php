<?php

namespace Tests\Feature;

use App\Models\Admin\Advice;
use App\Models\User;
use App\Services\AdviceDocument;
use App\Support\AdviceSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Bank advice security: server-built PDF, verification code/page, file fingerprint and sending controls. */
class AdviceSecurityTest extends TestCase
{
    use DatabaseTransactions;

    private $cashier;
    private $bank;
    private $branch;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Cache::forget('app.settings');
        $this->beforeApplicationDestroyed(function () { Cache::forget('app.settings'); });
        AdviceSettings::setCopyTo(['records@cocobod.gh']);

        $this->cashier = User::whereHas('role', function ($q) { $q->where('name', 'Chief Cashier'); })->firstOrFail();
        DB::table('users')->where('id', $this->cashier->id)->update(['sending_pin' => Hash::make('4826'), 'sending_pin_failures' => 0, 'sending_pin_locked_at' => null]);
        $this->cashier = $this->cashier->fresh();

        $this->bank = DB::table('banks')->insertGetId(['name' => 'Secure Bank']);
        $other = DB::table('banks')->insertGetId(['name' => 'Other Bank']);
        $this->branch = DB::table('branches')->insertGetId(['name' => 'Shared Branch']);
        DB::table('contacts')->insert([
            ['email' => 'manager@securebank.com', 'branch_id' => $this->branch, 'bank_id' => $this->bank],
            // Same branch name, different bank: must never receive this bank's advice.
            ['email' => 'staff@otherbank.com', 'branch_id' => $this->branch, 'bank_id' => $other],
        ]);
    }

    private function advice(bool $signed = true): Advice
    {
        $account = DB::table('bank_accounts')->insertGetId(['bank_id' => $this->bank, 'branch_id' => $this->branch, 'account_number' => '7001002003']);
        $created = '2026-12-02 10:00:00';
        $id = DB::table('advices')->insertGetId([
            'advice_date' => '2026-12-02', 'reference' => 'SPD/TEST/' . uniqid(), 'bank_id' => $this->bank, 'bank_account_id' => $account,
            'branch_id' => $this->branch, 'from_date' => '2026-12-01', 'to_date' => '2026-12-02', 'status' => $signed ? 'FINANCE_SIGNED' : 'PENDING',
            'is_online' => 'NO', 'created_at' => $created, 'updated_at' => $created,
            'cc_user_id' => $signed ? $this->cashier->id : null, 'cc_name' => '<p>Chief Cashier</p>', 'cc_role' => '<p>CHIEF CASHIER</p>',
            'dd_user_id' => $signed ? $this->cashier->id : null, 'dd_name' => '<p>Finance Director</p>',
        ]);
        $advice = Advice::findOrFail($id);
        foreach ([['Kwame Asante', 1250050, '000101'], ['Ama Serwaa', 99900, '000102']] as [$name, $pesewas, $cheque]) {
            $payee = DB::table('payees')->insertGetId(['name' => $name, 'type' => 'COMPANY']);
            DB::table('transactions')->insert([
                'payee_id' => $payee, 'amount' => $pesewas / 100, 'cheque_no' => $cheque, 'date' => '2026-12-02', 'status' => 'ADVICE_GENERATED',
                'bank_id' => $this->bank, 'bank_account_id' => $account, 'ad_ref' => $advice->reference, 'advice_created_at' => $created,
                'user_id' => $this->cashier->id, 'is_online' => 'NO',
            ]);
        }

        return $advice;
    }

    private function send(Advice $advice, array $extra = [])
    {
        return $this->actingAs($this->cashier)->postJson(route('admin.email.SendBankEmail'), $extra + ['advice_id' => $advice->id, 'pin' => '4826']);
    }

    private function sentMessages()
    {
        return app('mailer')->getSwiftMailer()->getTransport()->messages();
    }

    public function test_amounts_are_written_in_words(): void
    {
        $this->assertSame('Twelve thousand five hundred Ghana cedis and fifty pesewas only', AdviceDocument::amountInWords(1250050));
        $this->assertSame('One million two hundred and five thousand and seven Ghana cedis only', AdviceDocument::amountInWords(120500700));
        $this->assertSame('One Ghana cedi and one pesewa only', AdviceDocument::amountInWords(101));
        $this->assertSame('K7QM-3XPA', AdviceDocument::normaliseCode(' k7qm 3xpa '));
        $this->assertNull(AdviceDocument::normaliseCode('K7QM'));
    }

    public function test_the_letter_carries_its_security_features(): void
    {
        $advice = $this->advice();
        $code = AdviceDocument::verificationCode($advice);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{4}-[A-Z2-9]{4}$/', $code);
        $this->assertSame($code, AdviceDocument::verificationCode($advice->fresh()), 'The code never changes once issued');

        $pdf = $this->actingAs($this->cashier)->get(route('admin.advice.pdf', $advice->id))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $html = view('pdf.advice', [
            'advice' => $advice, 'records' => AdviceDocument::records($advice), 'summary' => AdviceDocument::summary($advice),
            'words' => AdviceDocument::amountInWords(1349950), 'code' => $code, 'verifyUrl' => 'u', 'verifyHome' => 'h', 'qr' => '', 'logo' => null,
            'cashier' => AdviceDocument::signer($advice, 'cc'), 'finance' => AdviceDocument::signer($advice, 'dd'), 'approved' => true,
        ])->render();
        $this->assertStringContainsString($code, $html);
        $this->assertStringContainsString('TOTAL (2 CHEQUES)', $html);
        $this->assertStringContainsString('13,499.50', $html);
        $this->assertMatchesRegularExpression('/Cheque numbers:<\/b>\s*000101 to 000102/', $html);
        $this->assertStringContainsString('Thirteen thousand four hundred and ninety-nine Ghana cedis and fifty pesewas only', $html);
    }

    public function test_sending_needs_the_pin_and_both_signatures(): void
    {
        $this->send($this->advice(), ['pin' => '0000'])->assertStatus(422)->assertJsonPath('field', 'pin');
        $this->send($this->advice(false))->assertStatus(422)->assertJsonFragment(['message' => 'Both the Chief Cashier and Finance must sign this advice before it can be sent.']);
        $this->assertCount(0, $this->sentMessages());

        $frontDesk = User::whereHas('role', function ($q) { $q->where('name', 'Front Desk Cashier'); })->firstOrFail();
        $this->actingAs($frontDesk)->postJson(route('admin.email.SendBankEmail'), ['advice_id' => $this->advice()->id, 'pin' => '4826']);
        $this->assertCount(0, $this->sentMessages());
    }

    public function test_bank_gets_the_server_pdf_and_the_send_is_recorded(): void
    {
        $advice = $this->advice();
        $this->send($advice)->assertOk();

        $messages = $this->sentMessages();
        $this->assertCount(1, $messages);
        $message = $messages[0];
        $this->assertSame(['manager@securebank.com'], array_keys($message->getTo()), 'Only this bank\'s contacts');
        $this->assertSame(['records@cocobod.gh'], array_keys($message->getCc()));
        $attachment = collect($message->getChildren())->first(function ($c) { return $c->getContentType() === 'application/pdf'; });
        $this->assertNotNull($attachment);

        $send = $advice->sends()->first();
        $this->assertSame(hash('sha256', $attachment->getBody()), $send->document_hash);
        $this->assertSame($attachment->getBody(), Storage::disk('local')->get($send->file_path));
        $this->assertSame(2, DB::table('transactions')->where('ad_ref', $advice->reference)->where('status', 'ADVICE_SENT')->count());
        $this->assertStringContainsString($advice->fresh()->verification_code, $message->getBody());

        // A second send needs a deliberate "send again".
        $this->send($advice)->assertStatus(409)->assertJsonPath('already_sent', true);
        $this->send($advice, ['resend' => 1])->assertOk();
        $this->assertSame(2, $advice->sends()->count());
    }

    public function test_banks_can_verify_the_advice_and_the_file(): void
    {
        $advice = $this->advice();
        $this->send($advice)->assertOk();
        $code = $advice->fresh()->verification_code;
        $file = Storage::disk('local')->get($advice->sends()->first()->file_path);

        $this->get(route('advice.verify', ['code' => strtolower(str_replace('-', ' ', $code))]))->assertRedirect(route('advice.verify.show', $code));
        $this->get(route('advice.verify.show', $code))->assertOk()
            ->assertSee('Genuine bank advice from the Seed Production Division')
            ->assertSee('KWAME ASANTE')->assertSee('13,499.50')->assertSee('7001002003');
        $this->get(route('advice.verify.show', 'ZZZZ-ZZZZ'))->assertOk()->assertSee('No bank advice or receipt has this code');

        $this->post(route('advice.verify.file', $code), ['file' => UploadedFile::fake()->createWithContent('advice.pdf', $file)])
            ->assertOk()->assertSee('File confirmed');
        $this->post(route('advice.verify.file', $code), ['file' => UploadedFile::fake()->createWithContent('advice.pdf', $file . '%changed')])
            ->assertOk()->assertSee('File does not match');
    }

    public function test_unapproved_advice_is_flagged_on_the_verification_page(): void
    {
        $advice = $this->advice(false);
        $code = AdviceDocument::verificationCode($advice);

        $this->get(route('advice.verify.show', $code))->assertOk()->assertSee('This advice has not been fully approved')->assertDontSee('Genuine bank advice');
    }
}
