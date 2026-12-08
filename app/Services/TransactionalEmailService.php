<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;

class TransactionalEmailService
{
    public function config(): array
    {
        $host = SystemSetting::getValue('smtp_host', config('mail.mailers.smtp.host'));
        $port = (int) SystemSetting::getValue('smtp_port', config('mail.mailers.smtp.port', 587));
        $username = SystemSetting::getValue('smtp_username', config('mail.mailers.smtp.username'));
        $password = SystemSetting::getValue('smtp_password', config('mail.mailers.smtp.password'));
        $encryption = SystemSetting::getValue('smtp_encryption', 'tls');
        $fromAddress = SystemSetting::getValue('mail_from_address', config('mail.from.address'));
        $fromName = SystemSetting::getValue('mail_from_name', config('mail.from.name', 'TEAMHUB Portal'));

        $configured = ! empty($host) && ! in_array($host, ['127.0.0.1', 'localhost'], true) && ! empty($username);

        return [
            'host' => $host,
            'port' => $port,
            'username' => $username,
            'password' => $password,
            'encryption' => $encryption,
            'from_address' => $fromAddress,
            'from_name' => $fromName,
            'configured' => $configured,
        ];
    }

    /**
     * Performs a real TCP/SMTP connectivity check. Never simulates success.
     */
    public function testConnection(): array
    {
        $cfg = $this->config();
        if (empty($cfg['host'])) {
            return [
                'ok' => false,
                'status' => 'not_configured',
                'message' => 'SMTP host is not configured. Configure a transactional email provider (e.g., SendGrid, Mailgun, Postmark, or corporate SMTP).',
            ];
        }

        try {
            $errno = 0;
            $errstr = '';
            $target = ($cfg['encryption'] === 'ssl' ? 'ssl://' : '').$cfg['host'];
            $socket = @fsockopen($target, (int) $cfg['port'], $errno, $errstr, 6);

            if (! $socket) {
                return [
                    'ok' => false,
                    'status' => 'error',
                    'message' => "SMTP connection failed to {$cfg['host']}:{$cfg['port']} — {$errstr} ({$errno})",
                ];
            }

            $banner = fgets($socket, 512);
            fclose($socket);

            return [
                'ok' => true,
                'status' => 'connected',
                'message' => "Connected to SMTP server {$cfg['host']}:{$cfg['port']} (Banner: ".trim((string) $banner).')',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status' => 'error',
                'message' => 'SMTP connection error: '.$e->getMessage(),
            ];
        }
    }

    public function sendHtmlEmail(
        string $toEmail,
        string $subject,
        string $htmlBody,
        ?string $senderName = null,
        ?string $senderEmail = null
    ): array {
        $cfg = $this->config();
        if (! $cfg['configured']) {
            return [
                'ok' => false,
                'status' => 'not_configured',
                'error' => 'Transactional SMTP credentials are not configured. No external email was transmitted.',
            ];
        }

        try {
            Config::set('mail.mailers.teamhub_smtp', [
                'transport' => 'smtp',
                'host' => $cfg['host'],
                'port' => $cfg['port'],
                'username' => $cfg['username'],
                'password' => $cfg['password'],
                'scheme' => $cfg['encryption'] === 'ssl' ? 'smtps' : 'smtp',
            ]);

            $fromEmail = $senderEmail ?: $cfg['from_address'];
            $fromName = $senderName ?: $cfg['from_name'];

            Mail::mailer('teamhub_smtp')->html($htmlBody, function ($message) use ($toEmail, $subject, $fromEmail, $fromName) {
                $message->to($toEmail)
                    ->from($fromEmail, $fromName)
                    ->subject($subject);
            });

            return [
                'ok' => true,
                'status' => 'sent',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'status' => 'failed',
                'error' => $e->getMessage(),
            ];
        }
    }
}
