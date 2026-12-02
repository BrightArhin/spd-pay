<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\AppBaseController;
use App\Jobs\SendBulkSMS;
use App\Jobs\SendSMS;
use App\Models\Admin\Advice;
use App\Models\Admin\Bank;
use App\Models\Admin\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Twilio\Rest\Client;
use App\Jobs\UpdateAccountBalance;

class
BulkSmsController extends AppBaseController
{


    public function sendSms( Request $request )
    {

        global $template;
        $advicePayees = $request->advicePayees;
        $message = $request->message;

        try{
            $advice = Advice::find($request->advice_id);

            $advice->status= 'SMS_SENT';
            $advice->save();
            $transactions = Transaction::where('ad_ref', $advice->reference)->get();
            foreach ($transactions as $transaction){
                if($transaction->status == 'ADVICE_GENERATED' && $transaction->is_online == "YES"){
                    $transaction->status = "ADVICE_SENT";
                    $transaction->save();
                }
            }
            // Post the advice debit immediately so the balance never depends on a queue worker.
            try {
                UpdateAccountBalance::dispatchSync($advicePayees, $advice->reference);
            } catch (\Throwable $balanceError) {
                report($balanceError);
            }
            SendBulkSMS::dispatch($advicePayees, $message);
            return response()->json( ['success'=>" Sending SMS in background"] );
		}catch (\Exception $exception){
		    return response()->json(["error"=>$exception->getTrace()]);
        }

    }

    public function sendBankEmail(Request $request){

     try{
        $advice = Advice::find($request->advice_id);
        $bank = Bank::find($advice->bank_id);

        $data["email"] = $bank->email;
        $data["title"] = "Cocobod Bank Advice";
        $data["body"] = "This is Demo";
       }
      catch(\Exception $exception ){
           return response()->json(['error'=>$exception->getMessage()]);
       }

        try{
            $time = Carbon::now()->format('Y-m-d H:i:s');
            $decodedData = base64_decode($request->data);
            $filename = 'Bank_Advice'.$time.'.pdf';
           // return $filename;
// write the data out to the file
            $fp = fopen($filename, 'wb');
            fwrite($fp, $decodedData);
            fclose($fp);
            Mail::send('emails.advice_mail', $data, function($message)use($filename, $data) {
                $message->to($data["email"])
                    ->subject($data["title"]);
                $message->attach($filename);
            });
            unlink($filename);
            return response()->json(['success'=>'Sent successfully']);
        }catch (\Exception $exception){
            return response()->json(['error'=>$exception->getMessage()]);
        }
    }
}
