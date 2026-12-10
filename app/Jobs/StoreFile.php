<?php

namespace App\Jobs;

use App\Models\Admin\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class StoreFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $transaction;

    /**
     * Create a new job instance.
     *
     * @param Transaction $transaction
     */
    public function __construct(Transaction $transaction)
    {
        $this->transaction = $transaction;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $this->storeFile($this->transaction);
    }

    public function storeFile($transaction){

        if (\request()->hasFile('file')) {
            $fileName = \request()->file->hashName();
            $file = Transaction::findOrFail($transaction->id);
            if ($file->file_path != null) {
                \App\Support\UploadedFiles::delete($file->file_path);
            }
            $file['file_path'] = $fileName;
            $file->save();
            // Kept out of the public folder: staff open it at /storage/uploads/<name> when signed in.
            \request()->file->store(\App\Support\UploadedFiles::DIR, 'local');
        }
        return 'No file was uploaded';
    }
}
