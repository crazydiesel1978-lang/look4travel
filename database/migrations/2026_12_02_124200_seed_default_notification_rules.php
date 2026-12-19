<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $rules = [
            [
                'name' => 'За 3 дня до заезда',
                'event_type' => 'tour_start',
                'offset_days' => -3,
                'email_subject' => 'Скоро ваш тур, {{name}} — {{check_in}}',
                'email_body' => '<p style="margin:0 0 10px;font-size:16px;line-height:1.55;color:#243447;">Здравствуйте, <strong>{{name}}</strong>!</p><p style="margin:0 0 14px;font-size:22px;font-weight:800;color:#16324a;">Скоро ваш отпуск</p><p style="margin:0 0 8px;font-size:16px;line-height:1.55;color:#243447;">Тур начинается <strong>{{check_in}}</strong>.</p><p style="margin:0 0 16px;font-size:16px;line-height:1.55;color:#243447;">Направление: <strong>{{country}}</strong>.</p><p style="margin:0 0 8px;font-size:15px;line-height:1.55;color:#3b4a5a;">Ниже — памятка по вашей стране и короткий чеклист перед вылетом. Сохраните письмо или откройте полные версии по ссылкам.</p>{{country_memo}}{{before_trip}}<p style="margin:16px 0 0;font-size:15px;line-height:1.55;color:#243447;">Если остались вопросы — ответьте на это письмо, и мы сразу поможем.</p>',
                'sort' => 10,
            ],
            [
                'name' => 'На следующий день после возвращения',
                'event_type' => 'tour_end',
                'offset_days' => 1,
                'email_subject' => 'Как прошла поездка, {{name}}?',
                'email_body' => '<p>Здравствуйте, {{name}}!</p><p>Вы вернулись из поездки {{check_out}}. Будем рады вашему отзыву — это помогает другим путешественникам.</p><p>С уважением,<br>Look4travel</p>',
                'sort' => 20,
            ],
            [
                'name' => 'День рождения',
                'event_type' => 'birthday',
                'offset_days' => 0,
                'email_subject' => 'С днём рождения, {{name}}!',
                'email_body' => '<p>Дорогой(ая) {{name}}!</p><p>Поздравляем с днём рождения и желаем ярких путешествий.</p><p>Look4travel</p>',
                'sort' => 30,
            ],
            [
                'name' => 'Паспорт истекает через 90 дней',
                'event_type' => 'passport_expiry',
                'offset_days' => -90,
                'email_subject' => 'Срок паспорта заканчивается {{passport_expires}}',
                'email_body' => '<p>Здравствуйте, {{name}}!</p><p>По нашим данным, срок действия паспорта заканчивается <strong>{{passport_expires}}</strong>. Если планируете тур — лучше обновить документы заранее.</p><p>Look4travel</p>',
                'sort' => 40,
            ],
            [
                'name' => 'После оплаты',
                'event_type' => 'payment',
                'offset_days' => 0,
                'email_subject' => 'Оплата получена — {{agreement}}',
                'email_body' => '<p>Здравствуйте, {{name}}!</p><p>Мы получили оплату {{paid_amount}} по заявке <strong>{{agreement}}</strong> ({{paid_at}}).</p><p>Спасибо, что выбрали Look4travel!</p>',
                'sort' => 50,
            ],
        ];

        foreach ($rules as $rule) {
            DB::table('notification_rules')->updateOrInsert(
                [
                    'name' => $rule['name'],
                    'event_type' => $rule['event_type'],
                    'offset_days' => $rule['offset_days'],
                ],
                [
                    'is_active' => true,
                    'channel' => 'email',
                    'email_subject' => $rule['email_subject'],
                    'email_body' => $rule['email_body'],
                    'sort' => $rule['sort'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }
    }

    public function down(): void
    {
        DB::table('notification_rules')->whereIn('name', [
            'За 3 дня до заезда',
            'На следующий день после возвращения',
            'День рождения',
            'Паспорт истекает через 90 дней',
            'После оплаты',
        ])->delete();
    }
};
