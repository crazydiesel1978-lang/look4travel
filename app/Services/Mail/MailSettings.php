<?php

namespace App\Services\Mail;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Config;

class MailSettings
{
    public function apply(?SiteSetting $setting = null): void
    {
        $setting ??= SiteSetting::current();

        if (! filled($setting->mail_host)) {
            return;
        }

        $encryption = strtolower(trim((string) ($setting->mail_encryption ?: '')));
        $scheme = match ($encryption) {
            'ssl', 'smtps' => 'smtps',
            default => 'smtp',
        };

        Config::set('mail.default', 'smtp');
        Config::set('mail.mailers.smtp.transport', 'smtp');
        Config::set('mail.mailers.smtp.scheme', $scheme);
        Config::set('mail.mailers.smtp.host', $setting->mail_host);
        Config::set('mail.mailers.smtp.port', (int) ($setting->mail_port ?: ($scheme === 'smtps' ? 465 : 587)));
        Config::set('mail.mailers.smtp.username', $setting->mail_username);
        Config::set('mail.mailers.smtp.password', $setting->mail_password);

        if (filled($setting->mail_from_address)) {
            Config::set('mail.from.address', $setting->mail_from_address);
        }

        if (filled($setting->mail_from_name)) {
            Config::set('mail.from.name', $setting->mail_from_name);
        }
    }

    public function isConfigured(?SiteSetting $setting = null): bool
    {
        $setting ??= SiteSetting::current();

        return filled($setting->mail_host)
            && filled($setting->mail_from_address);
    }
}
