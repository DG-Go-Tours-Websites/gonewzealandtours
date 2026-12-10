<?php

namespace App\Console\Commands;

use App\Support\History;
use Illuminate\Console\Command;

class PurgeTrash extends Command
{
    protected $signature = 'nz:purge-trash';
    protected $description = 'Delete for good what has been in the admin Trash for 60 days, and history older than a year';

    public function handle(): int
    {
        History::purgeExpired();
        $this->info('Done.');

        return self::SUCCESS;
    }
}
