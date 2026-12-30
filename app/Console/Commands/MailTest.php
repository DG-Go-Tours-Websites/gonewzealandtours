<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class MailTest extends Command
{
    protected $signature = 'nz:mail-test {to : the address to send the test message to}';

    protected $description = 'Send one test email right now (not queued) and show the mail settings in use';

    public function handle(): int
    {
        $mailer = (string) config('mail.default');
        $cfg = (array) config("mail.mailers.$mailer");
        $this->line('Mailer:  '.$mailer.($mailer === 'log' ? '  (log only: nothing is really sent)' : ''));
        $this->line('Server:  '.($cfg['host'] ?? '-').':'.($cfg['port'] ?? '-').'  encryption: '.($cfg['scheme'] ?? $cfg['encryption'] ?? 'none'));
        $this->line('From:    '.config('mail.from.address').' ('.config('mail.from.name').')');
        $this->line('Queue:   '.config('queue.default').(config('queue.default') === 'sync' ? '' : '  (needs a queue worker or the enquiry emails wait)'));

        try {
            Mail::mailer($mailer)->raw('This is a test message from '.config('app.name').'. If you can read it, sending email works.', function ($m) {
                $m->to($this->argument('to'))->subject('Test email from '.config('app.name'));
            });
        } catch (\Throwable $e) {
            $this->error('Sending failed: '.$e->getMessage());

            return self::FAILURE;
        }
        $this->info('Sent to '.$this->argument('to').'. Check the inbox (and spam).');

        return self::SUCCESS;
    }
}
