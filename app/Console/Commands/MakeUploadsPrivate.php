<?php

namespace App\Console\Commands;

use App\Support\UploadedFiles;
use Illuminate\Console\Command;

class MakeUploadsPrivate extends Command
{
    protected $signature = 'uploads:make-private';

    protected $description = 'Move uploaded files (old signatures, cheque scans) out of the public folder. Safe to run again.';

    public function handle()
    {
        $result = UploadedFiles::makePrivate();

        $this->info($result['moved'] . ' file(s) moved out of the public folder.');
        if ($result['kept']) {
            $this->error(count($result['kept']) . ' file(s) could not be moved and are still in the public folder:');
            foreach ($result['kept'] as $name) {
                $this->line('  ' . $name);
            }

            return 1;
        }

        return 0;
    }
}
