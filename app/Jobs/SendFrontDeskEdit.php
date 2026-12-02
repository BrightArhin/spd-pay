<?php

namespace App\Jobs;

use App\Mail\ChiefCashierEdit;
use App\Mail\CompleteTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendFrontDeskEdit implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected $transaction;
    protected $user;
    public function __construct($transaction,$user)
    {
        $this->transaction = $transaction;
        $this->user = $user;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        if(sizeof($this->user)>0){
            foreach ($this->user as $user){
                Mail::to($user->email)->send(new ChiefCashierEdit($this->transaction));
            }
        }
    }
}
