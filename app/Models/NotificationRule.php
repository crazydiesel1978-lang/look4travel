<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'event_type',
    'offset_days',
    'is_active',
    'channel',
    'email_subject',
    'email_body',
    'sort',
])]
class NotificationRule extends Model
{
    public const TYPE_TOUR_START = 'tour_start';

    public const TYPE_TOUR_END = 'tour_end';

    public const TYPE_BIRTHDAY = 'birthday';

    public const TYPE_PASSPORT_EXPIRY = 'passport_expiry';

    public const TYPE_PAYMENT = 'payment';

    public const TYPE_ALL_WITH_EMAIL = 'all_with_email';

    protected function casts(): array
    {
        return [
            'offset_days' => 'integer',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function eventTypeOptions(): array
    {
        return [
            self::TYPE_TOUR_START => 'Дата начала тура',
            self::TYPE_TOUR_END => 'Дата окончания тура',
            self::TYPE_BIRTHDAY => 'Дата рождения',
            self::TYPE_PASSPORT_EXPIRY => 'Окончание паспорта',
            self::TYPE_PAYMENT => 'Факт оплаты',
            self::TYPE_ALL_WITH_EMAIL => 'Все туристы с email',
        ];
    }

    public function isBroadcast(): bool
    {
        return $this->event_type === self::TYPE_ALL_WITH_EMAIL;
    }

    public function eventTypeLabel(): string
    {
        return self::eventTypeOptions()[$this->event_type] ?? $this->event_type;
    }

    public function offsetLabel(): string
    {
        if ($this->isBroadcast()) {
            return 'вручную, 1 письмо/мин';
        }

        $days = (int) $this->offset_days;
        $pace = ' · очередь 1/мин';

        if ($days === 0) {
            return 'в день события'.$pace;
        }

        $abs = abs($days);
        $word = $this->dayWord($abs);

        return ($days < 0
            ? "за {$abs} {$word} до"
            : "через {$abs} {$word} после").$pace;
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(NotificationDispatch::class);
    }

    private function dayWord(int $count): string
    {
        $mod100 = $count % 100;
        $mod10 = $count % 10;

        if ($mod10 === 1 && $mod100 !== 11) {
            return 'день';
        }

        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 10 || $mod100 >= 20)) {
            return 'дня';
        }

        return 'дней';
    }
}
