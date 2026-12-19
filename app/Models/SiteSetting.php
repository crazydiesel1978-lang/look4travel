<?php

namespace App\Models;

use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'logo_path',
    'phone',
    'email',
    'address',
    'footer_text',
    'copyright',
    'infoflot_key',
    'tochka_jwt',
    'tochka_client_id',
    'tochka_account_id',
    'tochka_merchant_id',
    'tochka_customer_code',
    'mag_oauth_name',
    'mag_client_secret',
    'mag_access_token',
    'mag_token_expires_at',
    'mail_host',
    'mail_port',
    'mail_username',
    'mail_password',
    'mail_encryption',
    'mail_from_address',
    'mail_from_name',
    'metrika_counter_id',
    'metrika_oauth_token',
    'max_bot_token',
    'max_chat_id',
    'max_webhook_secret',
    'max_channel_url',
])]
class SiteSetting extends Model
{
    protected function casts(): array
    {
        return [
            'mag_token_expires_at' => 'datetime',
            'mail_port' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'copyright' => '© '.date('Y').' Look4travel',
            ],
        );
    }

    public function logoUrl(): string
    {
        if (filled($this->logo_path)) {
            return '/storage/'.ltrim($this->logo_path, '/');
        }

        return '/images/logo.png';
    }

    public function footerHtml(): string
    {
        if (blank($this->footer_text)) {
            return '';
        }

        return RichContentRenderer::make($this->footer_text)->toHtml();
    }
}
