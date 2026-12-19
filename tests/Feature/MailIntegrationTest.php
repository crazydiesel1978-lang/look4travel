<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Mail\MailSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class MailIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_admin_mail_page_is_available(): void
    {
        $this->actingAs(User::query()->first());

        $this->get('/admin/mail')
            ->assertOk()
            ->assertSee('Интеграция с почтой')
            ->assertSee('SMTP')
            ->assertSee('Что нужно для подключения')
            ->assertSee('Отправить тест');
    }

    public function test_mail_settings_apply_smtp_config(): void
    {
        SiteSetting::current()->update([
            'mail_host' => 'smtp.example.test',
            'mail_port' => 465,
            'mail_username' => 'order@look4travel.ru',
            'mail_password' => 'secret',
            'mail_encryption' => 'ssl',
            'mail_from_address' => 'order@look4travel.ru',
            'mail_from_name' => 'Look4travel',
        ]);

        app(MailSettings::class)->apply();

        $this->assertSame('smtp', Config::get('mail.default'));
        $this->assertSame('smtps', Config::get('mail.mailers.smtp.scheme'));
        $this->assertSame('smtp.example.test', Config::get('mail.mailers.smtp.host'));
        $this->assertSame(465, Config::get('mail.mailers.smtp.port'));
        $this->assertSame('order@look4travel.ru', Config::get('mail.from.address'));
        $this->assertSame('Look4travel', Config::get('mail.from.name'));
    }

    public function test_admin_can_save_mail_settings_and_send_test(): void
    {
        Mail::fake();

        $this->actingAs(User::query()->first());

        Livewire::test(\App\Filament\Pages\MailIntegration::class)
            ->set('data', [
                'mail_host' => 'smtp.example.test',
                'mail_port' => 587,
                'mail_encryption' => 'tls',
                'mail_username' => 'order@look4travel.ru',
                'mail_password' => 'secret-pass',
                'mail_from_address' => 'order@look4travel.ru',
                'mail_from_name' => 'Look4travel',
                'mail_test_to' => 'qa@look4travel.ru',
            ])
            ->call('save');

        $setting = SiteSetting::current()->fresh();

        $this->assertSame('smtp.example.test', $setting->mail_host);
        $this->assertSame(587, $setting->mail_port);
        $this->assertSame('tls', $setting->mail_encryption);
        $this->assertSame('secret-pass', $setting->mail_password);
        $this->assertSame('order@look4travel.ru', $setting->mail_from_address);

        Livewire::test(\App\Filament\Pages\MailIntegration::class)
            ->set('data.mail_test_to', 'qa@look4travel.ru')
            ->call('sendTestMail')
            ->assertNotified();

        Mail::assertSent(\App\Mail\TestMail::class, function (\App\Mail\TestMail $mail): bool {
            return $mail->hasTo('qa@look4travel.ru');
        });
    }
}
