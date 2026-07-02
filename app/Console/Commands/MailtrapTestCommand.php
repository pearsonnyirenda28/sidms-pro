<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Mailtrap\MailtrapClient;
use Mailtrap\Mime\MailtrapEmail;
use Symfony\Component\Mime\Address;

class MailtrapTestCommand extends Command
{
    protected $signature = 'mailtrap:test';
    protected $description = 'Send a test email using Mailtrap API';

    public function handle()
    {
        $apiToken = env('MAILTRAP_API_TOKEN');
        if (!$apiToken) {
            $this->error('MAILTRAP_API_TOKEN missing in .env');
            return;
        }

        $email = (new MailtrapEmail())
            ->from(new Address('hello@demomailtrap.co', 'Mailtrap Test'))
            ->to(new Address('personalcomputerlab@gmail.com'))
            ->subject('Test from SIDMS Pro')
            ->text('This is a test email sent via Mailtrap API.');

        $client = MailtrapClient::initSendingEmails(apiKey: $apiToken);
        $response = $client->send($email);

        $this->info('Email sent!');
        $this->line('Response: ' . json_encode($response));
    }
}