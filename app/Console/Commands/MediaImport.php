<?php

namespace App\Console\Commands;

use App\Services\MediaImporter;
use Illuminate\Console\Command;

class MediaImport extends Command
{
    protected $signature = 'nz:media-import';

    protected $description = 'List the images already in storage on the Admin > Media screen';

    public function handle(): int
    {
        $this->info('Added '.MediaImporter::run().' pictures.');

        return self::SUCCESS;
    }
}
