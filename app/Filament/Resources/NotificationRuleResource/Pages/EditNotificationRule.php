<?php

namespace App\Filament\Resources\NotificationRuleResource\Pages;

use App\Filament\Resources\NotificationRuleResource;
use App\Mail\NotificationEventMail;
use App\Models\NotificationRule;
use App\Models\SiteSetting;
use App\Services\Mail\MailSettings;
use App\Services\Notifications\ManagerSignatureResolver;
use App\Services\Notifications\NotificationEventRunner;
use App\Services\Notifications\NotificationTemplate;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EditNotificationRule extends EditRecord
{
    protected static string $resource = NotificationRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('queueBroadcast')
                ->label('Поставить в очередь')
                ->icon(Heroicon::OutlinedQueueList)
                ->color('warning')
                ->visible(fn (): bool => $this->record instanceof NotificationRule && $this->record->isBroadcast())
                ->requiresConfirmation()
                ->modalHeading('Запустить массовую рассылку?')
                ->modalDescription('Письма уйдут всем туристам с email (уникально), по 1 письму в минуту. Отписавшиеся пропускаются.')
                ->action(function (): void {
                    $this->queueBroadcast();
                }),
            Action::make('cancelQueue')
                ->label('Отменить очередь')
                ->icon(Heroicon::OutlinedXMark)
                ->color('danger')
                ->visible(function (): bool {
                    if (! $this->record instanceof NotificationRule || ! $this->record->isBroadcast()) {
                        return false;
                    }

                    return app(NotificationEventRunner::class)->queuedRemaining($this->record) > 0;
                })
                ->requiresConfirmation()
                ->action(function (): void {
                    /** @var NotificationRule $rule */
                    $rule = $this->record;
                    $cancelled = app(NotificationEventRunner::class)->cancelQueued($rule);

                    Notification::make()
                        ->title('Очередь отменена')
                        ->body('Отменено писем: '.$cancelled)
                        ->success()
                        ->send();
                }),
            Action::make('sendTestMail')
                ->label('Тестовое письмо')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('gray')
                ->form([
                    TextInput::make('test_email')
                        ->label('Куда отправить')
                        ->email()
                        ->required()
                        ->default(fn (): ?string => SiteSetting::current()->mail_from_address),
                ])
                ->action(function (array $data): void {
                    $this->sendTestMail((string) $data['test_email']);
                }),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['channel'] = 'email';

        if (($data['event_type'] ?? null) === NotificationRule::TYPE_ALL_WITH_EMAIL) {
            $data['offset_days'] = 0;
        }

        return $data;
    }

    private function queueBroadcast(): void
    {
        /** @var NotificationRule $rule */
        $rule = $this->record;

        try {
            $this->save(shouldRedirect: false);
        } catch (Throwable) {
            // Form may already be saved; continue with persisted rule.
        }

        $rule->refresh();

        try {
            $stats = app(NotificationEventRunner::class)->queueBroadcast($rule);
            $minutes = max(1, (int) $stats['queued']);

            Notification::make()
                ->title('Рассылка поставлена в очередь')
                ->body(sprintf(
                    'В очереди: %d, пропущено: %d. Примерное время: ~%d мин. Кампания: %s',
                    $stats['queued'],
                    $stats['skipped'],
                    $minutes,
                    $stats['campaign_id'],
                ))
                ->success()
                ->send();
        } catch (Throwable $exception) {
            Notification::make()
                ->title('Не удалось поставить в очередь')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
    }

    private function sendTestMail(string $to): void
    {
        $setting = SiteSetting::current();
        $mailSettings = app(MailSettings::class);

        if (! $mailSettings->isConfigured($setting)) {
            Notification::make()
                ->title('Сначала настройте SMTP')
                ->body('Откройте «Почта» в админке и сохраните хост и отправителя.')
                ->warning()
                ->send();

            return;
        }

        try {
            $state = $this->form->getState();
        } catch (Throwable) {
            $state = [];
        }

        /** @var NotificationRule $rule */
        $rule = $this->record;
        $subjectTemplate = (string) ($state['email_subject'] ?? $rule->email_subject);
        $bodyTemplate = (string) ($state['email_body'] ?? $rule->email_body);

        if ($subjectTemplate === '' || $bodyTemplate === '') {
            Notification::make()
                ->title('Заполните тему и текст письма')
                ->warning()
                ->send();

            return;
        }

        $template = app(NotificationTemplate::class);
        $runner = app(NotificationEventRunner::class);
        $sample = $template->sampleOrder($to);
        $sample->manager_name = 'Маркова Ю. П.';
        $subject = $template->render($subjectTemplate, $sample);
        $html = $template->render($bodyTemplate, $sample);
        $manager = app(ManagerSignatureResolver::class)->forOrder($sample);
        $unsubscribeUrl = $runner->unsubscribeUrl($to);

        try {
            $mailSettings->apply($setting);
            Mail::to($to)->send(new NotificationEventMail(
                $rule,
                $subject,
                $html,
                $manager,
                $unsubscribeUrl,
                isBroadcast: $rule->isBroadcast(),
            ));

            Notification::make()
                ->title('Тестовое письмо отправлено')
                ->body('Проверьте ящик '.$to)
                ->success()
                ->send();
        } catch (Throwable $exception) {
            Notification::make()
                ->title('Не удалось отправить')
                ->body($exception->getMessage())
                ->danger()
                ->send();
        }
    }
}
