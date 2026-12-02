<?php

namespace App\Jobs;

use App\Models\Admin\Signatures;
use App\Models\Admin\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class StoreSignature implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $signature;

    /**
     * Create a new job instance.
     *
     * @param $signature
     */
    public function __construct($signature)
    {
        $this->signature = $signature;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->storeFile($this->signature);
    }

    public function storeFile($signature){

        if (\request()->hasFile('file')) {
            $fileName = \request()->file->hashName();
            $file = Signatures::whereId($signature->id)->first();
            if ($file->file_path != null) {
                Storage::delete('/public/uploads/' . $file->file_path);
            }
            $file['file_path'] = $fileName;
            $file->save();
            \request()->file->store('uploads', 'public');
        }
        return 'No file was uploaded';
    }
}
