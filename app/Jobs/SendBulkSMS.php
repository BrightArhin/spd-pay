<?php /** @noinspection ALL */

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;
use Illuminate\Support\Facades\Http;
//use Twilio\Rest\Client;

//use Illuminate\Notifications\Notification;
//use NotificationChannels\Hubtel\HubtelChannel;
//use NotificationChannels\Hubtel\HubtelMessage;

class SendBulkSMS implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $advicePayees;
    protected  $template;
    protected $phone_numbers;
    protected $message;

    /**
     * Create a new job instance.
     *
     * @param $advicePayees
     * @param $template
     * @param $phone_numbers
     */
    public function __construct($advicePayees, $template)
    {
        $this->advicePayees = $advicePayees;
        $this->template = $template;

    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
//        $sid    = env( 'TWILIO_SID' );
//        $token  = env( 'TWILIO_AUTH_TOKEN' );
//        $client = new Client( config('services.twilio.sid'), config('services.twilio.token') );
        $this->message = $this->template;
        $count = 0;


        foreach($this->advicePayees as $payee )
        {
            $count++;


            if(strpos($this->template, "[payee]") !== false){
                $this->template =  str_replace("[payee]"," ".strtoupper($payee['payee_name']), $this->template);
            }

 	       if(strpos($this->template, "[narration]") !== false){
                $this->template =  str_replace("[narration]"," ".strtoupper($payee['narration']), $this->template);
            }

            if(strpos($this->template, "[amount]") !== false){
                $this->template =  str_replace("[amount]"," ".strtoupper($payee['amount']), $this->template);
            }



            if(strpos($this->template, "[transcode]") !== false){
                $this->template =  str_replace("[transcode]"," ".$payee['transcode'], $this->template);
            }


            if($payee['phone_number'] != null && ($payee['status']=='ADVICE_SENT' || $payee['status']=='ADVICE_GENERATED')){
		        $phone_number = '+233'.$payee['phone_number'];
                $this->sendSMS($phone_number, $this->template);
            }

            if($payee['phone_number_2'] != null && ($payee['status']=='ADVICE_SENT' || $payee['status']=='ADVICE_GENERATED')){
		        $phone_number = '+233'.$payee['phone_number_2'];
                $this->sendSMS($phone_number, $this->template);
            }

            if($payee['phone_number_3'] != null && ($payee['status']=='ADVICE_SENT' || $payee['status']=='ADVICE_GENERATED')){
                $phone_number = '+233'.$payee['phone_number_3'];
                $this->sendSMS($phone_number, $this->template);
            }

            $this->template = $this->message;

        }

    }

    public function failed(Throwable $exception)
    {
        return response()->json(['error'=>'Sending SMS failed']);
    }


    public function sendSMS($to, $content){
        $client_id = config('hubtel.account.key');
        $client_secret = config('hubtel.account.secret');
        $response = Http::get('https://smsc.hubtel.com/v1/messages/send',[
            'clientsecret'=>$client_secret,
            'clientid'=>$client_id,
            'from'=>'SPDPAY',
            'to'=>$to,
            'content'=>$content
        ]);

    }
}
