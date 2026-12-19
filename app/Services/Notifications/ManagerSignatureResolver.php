<?php

namespace App\Services\Notifications;

use App\Models\Manager;
use App\Models\MagTravelOrder;
use App\Models\SiteSetting;

class ManagerSignatureResolver
{
    /**
     * Lead manager from this Mag booking (путёвка), then site fallbacks.
     *
     * @return array{name: string, title: ?string, email: ?string, phone: ?string, photo_url: ?string, mag_name: ?string}
     */
    public function forOrder(MagTravelOrder $order): array
    {
        $payload = is_array($order->payload) ? $order->payload : [];
        $magName = trim((string) (
            $order->manager_name
            ?: ($payload['Manager'] ?? '')
            ?: ($payload['LeadManager'] ?? '')
            ?: ($payload['MainManager'] ?? '')
        ));
        $profile = Manager::findByMagName($magName !== '' ? $magName : null);
        $settings = SiteSetting::current();

        $fallbackEmail = filled($payload['ManagerEmail'] ?? null)
            ? (string) $payload['ManagerEmail']
            : ($settings->mail_from_address ?: 'order@look4travel.ru');
        $fallbackPhone = filled($payload['ManagerPhone'] ?? null)
            ? (string) $payload['ManagerPhone']
            : ($settings->phone ?: null);

        if ($profile) {
            return [
                'name' => $profile->display_name,
                'title' => $profile->title,
                'email' => $profile->email ?: $fallbackEmail,
                'phone' => $profile->phone ?: $fallbackPhone,
                'photo_url' => $profile->photoUrl(),
                'mag_name' => $profile->mag_name,
            ];
        }

        return [
            'name' => $magName !== '' ? $magName : 'Команда Look4travel',
            'title' => 'Менеджер по туризму',
            'email' => $fallbackEmail,
            'phone' => $fallbackPhone,
            'photo_url' => null,
            'mag_name' => $magName !== '' ? $magName : null,
        ];
    }
}
