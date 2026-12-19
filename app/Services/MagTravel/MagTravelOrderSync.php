<?php

namespace App\Services\MagTravel;

use App\Models\MagTravelOrder;
use Illuminate\Support\Carbon;

class MagTravelOrderSync
{
    /** @var array<int, array{FirstName?: string, MiddleName?: string, Name?: string}> */
    private array $clientCache = [];

    public function __construct(private MagTravelClient $client) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{imported: int, pages: int, total: int}
     */
    public function sync(array $filters = [], int $perPage = 100, ?int $maxPages = null): array
    {
        $imported = 0;
        $pages = 0;
        $total = 0;
        $page = 1;
        $maxPages ??= 200;

        do {
            $payload = $this->client->get('/api/OrderApi/All', array_merge([
                'PerPage' => $perPage,
                'CurrentPage' => $page,
                'NoAnnuled' => 'true',
            ], $filters));

            $items = $payload['Items'] ?? [];
            if (! is_array($items)) {
                $items = [];
            }

            $total = (int) ($payload['SearchInfo']['ResultsCount'] ?? $total);
            $pageCount = max(1, (int) ($payload['SearchInfo']['PageCount'] ?? $page));

            $clientIds = [];
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $customerId = (int) ($item['CustomerId'] ?? 0);
                if ($customerId > 0) {
                    $clientIds[$customerId] = true;
                }
            }
            $this->warmClientCache(array_keys($clientIds));

            foreach ($items as $item) {
                if (! is_array($item) || blank($item['Id'] ?? null)) {
                    continue;
                }

                $this->upsert($item);
                $imported++;
            }

            $pages++;
            $page++;
        } while ($page <= $pageCount && $page <= $maxPages && $items !== []);

        return [
            'imported' => $imported,
            'pages' => $pages,
            'total' => $total,
        ];
    }

    /**
     * @return array{imported: int, pages: int, total: int}
     */
    public function syncCreatedBetween(string $fromDmY, string $toDmY, int $perPage = 100): array
    {
        return $this->sync([
            'DateCreateFrom' => [
                'Serialized' => $fromDmY,
                'HasValue' => true,
            ],
            'DateCreateTo' => [
                'Serialized' => $toDmY,
                'HasValue' => true,
            ],
        ], $perPage);
    }

    /**
     * Синхронизация путёвок по дате заезда (DateBegin).
     *
     * @return array{imported: int, pages: int, total: int}
     */
    public function syncCheckInBetween(string $fromDmY, string $toDmY, int $perPage = 100): array
    {
        return $this->sync([
            'DateBeginFrom' => [
                'Serialized' => $fromDmY,
                'HasValue' => true,
            ],
            'DateBeginTo' => [
                'Serialized' => $toDmY,
                'HasValue' => true,
            ],
        ], $perPage);
    }

    /**
     * Sync by tour end date (DateFinish).
     *
     * @return array{imported: int, pages: int, total: int}
     */
    public function syncCheckOutBetween(string $fromDmY, string $toDmY, int $perPage = 100): array
    {
        return $this->sync([
            'DateFinishFrom' => [
                'Serialized' => $fromDmY,
                'HasValue' => true,
            ],
            'DateFinishTo' => [
                'Serialized' => $toDmY,
                'HasValue' => true,
            ],
        ], $perPage);
    }

    /**
     * Подтянуть имя/отчество из ClientApi для уже сохранённых путёвок.
     *
     * @return array{updated: int, missing: int}
     */
    public function enrichCustomerNames(?int $limit = null): array
    {
        $query = MagTravelOrder::query()
            ->whereNotNull('customer_mag_id')
            ->where('customer_mag_id', '>', 0)
            ->where(function ($q): void {
                $q->whereNull('customer_first_name')
                    ->orWhere('customer_first_name', '')
                    ->orWhereNull('customer_middle_name')
                    ->orWhere('customer_middle_name', '');
            })
            ->orderBy('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        $orders = $query->get();
        $ids = $orders->pluck('customer_mag_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
        $this->warmClientCache($ids);

        $updated = 0;
        $missing = 0;

        foreach ($orders as $order) {
            $client = $this->clientCache[(int) $order->customer_mag_id] ?? null;
            if (! $client) {
                $missing++;

                continue;
            }

            $first = trim((string) ($client['FirstName'] ?? ''));
            $middle = trim((string) ($client['MiddleName'] ?? ''));

            $order->fill([
                'customer_first_name' => $first !== '' ? $first : $order->customer_first_name,
                'customer_middle_name' => $middle !== '' ? $middle : $order->customer_middle_name,
            ])->save();

            $updated++;
        }

        return ['updated' => $updated, 'missing' => $missing];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function upsert(array $item): MagTravelOrder
    {
        $touristName = $this->touristName($item);
        $operatorPaid = (float) ($item['OperatorPayed'] ?? 0);

        $phone = trim((string) ($item['CustomerCellPhone'] ?? $item['CustomerPhone'] ?? ''));
        $email = trim((string) ($item['CustomerEmail'] ?? ''));
        $customerMagId = (int) ($item['CustomerId'] ?? 0);
        $client = $customerMagId > 0 ? ($this->clientCache[$customerMagId] ?? null) : null;

        $firstName = trim((string) (
            ($client['FirstName'] ?? null)
            ?: ($item['CustomerFirstName'] ?? '')
        ));
        $middleName = trim((string) ($client['MiddleName'] ?? ''));

        return MagTravelOrder::query()->updateOrCreate(
            ['mag_id' => (int) $item['Id']],
            [
                'agreement_code' => (string) ($item['Code'] ?? ''),
                'supplier_booking_code' => filled($item['SupplierBookingCode'] ?? null)
                    ? (string) $item['SupplierBookingCode']
                    : null,
                'tourist_name' => $touristName,
                'customer_mag_id' => $customerMagId > 0 ? $customerMagId : null,
                'customer_first_name' => $firstName !== '' ? $firstName : null,
                'customer_middle_name' => $middleName !== '' ? $middleName : null,
                'customer_email' => $email !== '' ? $email : null,
                'customer_phone' => $phone !== '' ? $phone : null,
                'customer_birth_on' => $this->magDate($item['CustomerBirthDate'] ?? null),
                'passport_expires_on' => $this->magDate(
                    $item['CustomerPassportExpireDate']
                        ?? $item['CustomerPassportExpiryDate']
                        ?? $item['PassportExpireDate']
                        ?? $item['PassportValidTo']
                        ?? null
                ),
                'last_pay_on' => $this->magDate($item['LastPayDate'] ?? null),
                'tourist_paid_amount' => isset($item['Payed']) ? (float) $item['Payed'] : null,
                'manager_name' => filled($item['Manager'] ?? null) ? trim((string) $item['Manager']) : null,
                'tourist_amount' => (float) ($item['Payed'] ?? 0),
                // В Mag сумма к ТО часто приходит со знаком «−» (расход).
                'operator_amount' => abs($operatorPaid),
                'planned_profit' => (float) ($item['PlannedProfit'] ?? 0),
                'fact_profit' => (float) ($item['FactProfit'] ?? 0),
                'total_price' => isset($item['TotalPrice']) ? (float) $item['TotalPrice'] : null,
                'net_cost' => isset($item['NetCost']) ? (float) $item['NetCost'] : null,
                'currency' => $item['Currency'] ?? null,
                'status_name' => $item['StatusName'] ?? null,
                'operator_pay_status' => $item['PayedTO'] ?? null,
                'supplier' => $item['Supplier'] ?? null,
                'country' => $item['Country'] ?? null,
                'created_on' => $this->magDate($item['CreateDate'] ?? null),
                'check_in_on' => $this->magDate($item['CheckInDate'] ?? null),
                'check_out_on' => $this->magDate($item['CheckOutDate'] ?? null),
                'payload' => $item,
                'synced_at' => now(),
            ],
        );
    }

    /**
     * @param  list<int>  $ids
     */
    private function warmClientCache(array $ids): void
    {
        $missing = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0 && ! array_key_exists($id, $this->clientCache)) {
                $missing[] = $id;
            }
        }

        if ($missing === []) {
            return;
        }

        foreach (array_chunk($missing, 50) as $chunk) {
            try {
                $payload = $this->client->get('/api/ClientApi', [
                    'AvailableIds' => $chunk,
                    'PerPage' => max(count($chunk), 1),
                    'CurrentPage' => 1,
                ]);
            } catch (MagTravelException) {
                foreach ($chunk as $id) {
                    $this->clientCache[$id] = [];
                }

                continue;
            }

            $found = [];
            foreach ($payload['Items'] ?? [] as $client) {
                if (! is_array($client) || blank($client['ID'] ?? null)) {
                    continue;
                }
                $id = (int) $client['ID'];
                $this->clientCache[$id] = $client;
                $found[$id] = true;
            }

            foreach ($chunk as $id) {
                if (! isset($found[$id])) {
                    $this->clientCache[$id] = [];
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function touristName(array $item): string
    {
        if (filled($item['CustomerIndividual'] ?? null)) {
            return trim((string) $item['CustomerIndividual']);
        }

        $parts = array_filter([
            $item['CustomerName'] ?? null,
            $item['CustomerFirstName'] ?? null,
        ], fn ($value) => filled($value));

        return trim(implode(' ', $parts));
    }

    private function magDate(mixed $value): ?string
    {
        if (! is_array($value) || empty($value['HasValue'])) {
            return null;
        }

        $serialized = $value['Serialized'] ?? null;
        if (! filled($serialized)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('d.m.Y', (string) $serialized)->toDateString();
        } catch (\Throwable) {
            try {
                return Carbon::parse((string) $serialized)->toDateString();
            } catch (\Throwable) {
                return null;
            }
        }
    }
}
