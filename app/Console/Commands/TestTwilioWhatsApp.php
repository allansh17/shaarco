<?php

namespace App\Console\Commands;

use App\Services\TwilioWhatsAppService;
use Illuminate\Console\Command;

class TestTwilioWhatsApp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'twilio:test-whatsapp {--message= : Optional custom Body text}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test WhatsApp message via Twilio to all configured TWILIO_WHATSAPP_TO numbers';

    /** @var TwilioWhatsAppService */
    protected $twilio;

    public function __construct(TwilioWhatsAppService $twilio)
    {
        parent::__construct();
        $this->twilio = $twilio;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->line('Twilio WhatsApp test');
        $this->line(str_repeat('-', 40));

        $explicit = config('services.twilio.whatsapp_enabled');
        if ($explicit === false) {
            $this->error('TWILIO_WHATSAPP_ENABLED is false — sending is disabled.');

            return 1;
        }

        $missing = $this->twilio->missingConfigKeys();
        if (!empty($missing)) {
            $this->error('Missing required .env values: ' . implode(', ', $missing));
            $this->line('Set them in .env on the server, then run: php artisan config:clear');

            return 1;
        }

        $from = config('services.twilio.whatsapp_from');
        $toList = $this->twilio->whatsappToList();
        $contentSid = trim((string) config('services.twilio.whatsapp_content_sid', ''));

        $this->info('Account SID: ' . config('services.twilio.account_sid'));
        $this->info('From (raw): ' . $from);
        $this->info('To (' . count($toList) . '): ' . implode(', ', $toList));
        $this->info('Mode: ' . ($contentSid !== '' ? 'ContentSid template (' . $contentSid . ')' : 'plain Body (Sandbox-friendly)'));
        $this->warn('Auth token is configured (value never printed).');

        $message = $this->option('message');
        if (!$message) {
            $message = 'Shaar Co. Twilio WhatsApp test from shaar.ps at ' . date('Y-m-d H:i:s T');
        }

        $this->line('');
        $this->line('Sending: ' . $message);
        $this->line('');

        $results = $this->twilio->sendMessage($message, $contentSid !== '' ? [
            '1' => 'TEST',
            '2' => 'Test Customer',
            '3' => 'n/a',
            '4' => 'n/a',
            '5' => '0',
            '6' => 'artisan twilio:test-whatsapp',
            '7' => 'n/a',
            '8' => 'https://shaar.ps/order',
        ] : null);

        $failures = 0;
        foreach ($results as $result) {
            $to = $result['to'] !== '' ? $result['to'] : '(none)';
            $status = $result['status'] !== null ? (string) $result['status'] : 'n/a';
            $sid = $result['sid'] ?: 'n/a';

            if (!empty($result['ok'])) {
                $this->info("[OK] to={$to} http={$status} sid={$sid}");
            } else {
                $failures++;
                $error = $result['error'] ?: 'unknown error';
                $this->error("[FAIL] to={$to} http={$status} error={$error}");
                if (!empty($result['body'])) {
                    $this->line('Response: ' . $result['body']);
                }
            }
        }

        $this->line('');
        if ($failures > 0) {
            $this->error("Finished with {$failures} failure(s). Check Twilio Console + .env values.");

            return 1;
        }

        $this->info('All recipients accepted by Twilio.');

        return 0;
    }
}
