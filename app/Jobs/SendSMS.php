<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Twilio\Rest\Client;

class SendSMS implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    protected $phone_numbers;
    protected $input;

    /**
     * Create a new job instance.
     *
     * @param $phone_numbers
     * @param $input
     */
    public function __construct($phone_numbers , $input)
    {
        $this->phone_numbers = $phone_numbers;
        $this->input = $input;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

        if(array_key_exists("same", $this->input) && $this->input['same'] == true){
            $message = "Hello ".strtoupper($this->input['name']).' You have received your cheque with number :'.$this->input['cheque_no'].' of an amount '.'GH¢'.number_format( $this->input['amount'],2).' THANK YOU ';
        }elseif (array_key_exists("not_same", $this->input) && $this->input['not_same'] == true){
            $message = strtoupper($this->input['recipient_name']).' has taken a cheque with number :'.$this->input['cheque_no'].' of an amount '.'GH¢'.number_format( $this->input['amount'],2).' on your behalf';
        }
        else{
            $message = "Registration Alert\nHello ".strtoupper($this->input['name'])."\nYou have been successfully registered to receive alerts when your cheque is ready";
        }

        foreach ($this->phone_numbers as $phone_number){

            if($phone_number != null){
	         $the_number = '+233'.$phone_number;
             $this->sendSMS($the_number, $message);
	    }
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
