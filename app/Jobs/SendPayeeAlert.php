<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
class SendPayeeAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected $payee;
    
    public function __construct($payee)
    {
        $this->payee = $payee;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $message = 'Hello  '.strtoupper($this->payee->name).' Your payment voucher has reached the cash office for processing.You will be notified when your cheque is ready';
        if($this->payee->phone_number != null){
	         $the_number = '+233'.$this->payee->phone_number;
             $this->sendSMS($the_number, $message);
	}
       
       if($this->payee->phone_number_2 != null){
                 $the_number = '+233'.$this->payee->phone_number_2;
             $this->sendSMS($the_number, $message);
        }

       if($this->payee->phone_number_3 != null){
                 $the_number = '+233'.$this->payee->phone_number_3;
             $this->sendSMS($the_number, $message);
        }
    }

   
    public function sendSMS($to, $content){
        $client_id = config('hubtel.account.key');
        $client_secret = config('hubtel.account.secret');
        $response = Http::get('https://smsc.hubtel.com/v1/messages/send',[
            'clientsecret'=>$client_secret,
            'clientid'=>$client_id,
            'from'=>'COCOBOD-PAY',
            'to'=>$to,
            'content'=>$content
        ]);

    }

}
