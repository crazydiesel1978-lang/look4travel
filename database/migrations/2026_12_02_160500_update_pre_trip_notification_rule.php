<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $subject = 'Скоро ваш тур, {{name}} — {{check_in}}';
        $body = <<<'HTML'
<p style="margin:0 0 10px;font-size:16px;line-height:1.55;color:#243447;">Здравствуйте, <strong>{{name}}</strong>!</p>
<p style="margin:0 0 14px;font-size:22px;font-weight:800;color:#16324a;">Скоро ваш отпуск</p>
<p style="margin:0 0 8px;font-size:16px;line-height:1.55;color:#243447;">Тур начинается <strong>{{check_in}}</strong>.</p>
<p style="margin:0 0 16px;font-size:16px;line-height:1.55;color:#243447;">Направление: <strong>{{country}}</strong>.</p>
<p style="margin:0 0 8px;font-size:15px;line-height:1.55;color:#3b4a5a;">Ниже — памятка по вашей стране и короткий чеклист перед вылетом. Сохраните письмо или откройте полные версии по ссылкам.</p>
{{country_memo}}
{{before_trip}}
<p style="margin:16px 0 0;font-size:15px;line-height:1.55;color:#243447;">Если остались вопросы — ответьте на это письмо, и мы сразу поможем.</p>
HTML;

        DB::table('notification_rules')
            ->where('name', 'За 3 дня до заезда')
            ->where('event_type', 'tour_start')
            ->where('offset_days', -3)
            ->update([
                'email_subject' => $subject,
                'email_body' => $body,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('notification_rules')
            ->where('name', 'За 3 дня до заезда')
            ->where('event_type', 'tour_start')
            ->where('offset_days', -3)
            ->update([
                'email_subject' => 'Скоро ваш тур — {{check_in}}',
                'email_body' => '<p>Здравствуйте, {{name}}!</p><p>Напоминаем: ваш тур начинается <strong>{{check_in}}</strong>{{country}}.</p><p>Если остались вопросы — напишите нам.</p><p>Look4travel</p>',
                'updated_at' => now(),
            ]);
    }
};
