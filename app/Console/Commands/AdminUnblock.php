<?php

namespace App\Console\Commands;

use App\Services\LoginGuard;
use Illuminate\Console\Command;

/** For when every admin is locked out and nobody can reach the Unblock button. */
class AdminUnblock extends Command
{
    protected $signature = 'admin:unblock {ip? : the IP address to unblock} {--all : unblock every locked-out address}';

    protected $description = 'Lift an admin login lock-out';

    public function handle(): int
    {
        if ($this->option('all')) {
            foreach (LoginGuard::locked() as $row) {
                LoginGuard::unblock($row->ip);
                $this->info("Unblocked {$row->ip}");
            }

            return self::SUCCESS;
        }
        if (! $ip = $this->argument('ip')) {
            $this->error('Give an IP address, or use --all.');

            return self::FAILURE;
        }
        LoginGuard::unblock($ip);
        $this->info("{$ip} can sign in again.");

        return self::SUCCESS;
    }
}
