<?php

namespace App\Services\Finance;

use App\Models\PaymentType;
use App\Models\PaymentTypeMemory;
use App\Models\TochkaTransaction;

class PaymentTypeClassifier
{
    public function normalizeBasis(?string $basis): ?string
    {
        if ($basis === null) {
            return null;
        }

        $normalized = preg_replace('/\s+/u', ' ', trim($basis)) ?? '';
        $normalized = mb_strtolower($normalized);

        return $normalized !== '' ? $normalized : null;
    }

    public function hashBasis(?string $basis): ?string
    {
        $normalized = $this->normalizeBasis($basis);

        return $normalized ? hash('sha256', $normalized) : null;
    }

    public function remember(?string $basis, ?int $paymentTypeId): void
    {
        $hash = $this->hashBasis($basis);
        $normalized = $this->normalizeBasis($basis);

        if ($hash === null || $normalized === null) {
            return;
        }

        if ($paymentTypeId === null) {
            PaymentTypeMemory::query()->where('basis_hash', $hash)->delete();

            return;
        }

        if (! PaymentType::query()->whereKey($paymentTypeId)->exists()) {
            return;
        }

        PaymentTypeMemory::query()->updateOrCreate(
            ['basis_hash' => $hash],
            [
                'basis_text' => $normalized,
                'payment_type_id' => $paymentTypeId,
            ],
        );
    }

    public function resolveTypeId(?string $basis): ?int
    {
        return $this->resolveTypeIdFromMemory($basis)
            ?? $this->resolveTypeIdByKeywords($basis);
    }

    public function resolveTypeIdFromMemory(?string $basis): ?int
    {
        $hash = $this->hashBasis($basis);
        if ($hash === null) {
            return null;
        }

        $memory = PaymentTypeMemory::query()
            ->where('basis_hash', $hash)
            ->first();

        return $memory?->payment_type_id;
    }

    public function resolveTypeIdByKeywords(?string $basis): ?int
    {
        $normalized = $this->normalizeBasis($basis);
        if ($normalized === null) {
            return null;
        }

        $bestTypeId = null;
        $bestScore = 0;

        $types = PaymentType::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'keywords', 'sort_order']);

        foreach ($types as $type) {
            $keywords = $this->normalizeKeywords($type->keywords);
            if ($keywords === []) {
                continue;
            }

            $matchedLength = 0;
            foreach ($keywords as $keyword) {
                if (mb_strpos($normalized, $keyword) !== false) {
                    $matchedLength = max($matchedLength, mb_strlen($keyword));
                }
            }

            if ($matchedLength > $bestScore) {
                $bestScore = $matchedLength;
                $bestTypeId = (int) $type->id;
            }
        }

        return $bestTypeId;
    }

    /**
     * @param  array<int, string>|null  $keywords
     * @return list<string>
     */
    public function normalizeKeywords(?array $keywords): array
    {
        if ($keywords === null || $keywords === []) {
            return [];
        }

        $normalized = [];
        foreach ($keywords as $keyword) {
            if (! is_string($keyword)) {
                continue;
            }

            $value = $this->normalizeBasis($keyword);
            if ($value !== null) {
                $normalized[$value] = $value;
            }
        }

        return array_values($normalized);
    }

    public function applyToTransaction(TochkaTransaction $transaction, bool $overwrite = true): void
    {
        $memoryTypeId = $this->resolveTypeIdFromMemory($transaction->description);
        if ($memoryTypeId !== null) {
            if ((int) $transaction->payment_type_id === (int) $memoryTypeId) {
                return;
            }

            $transaction->forceFill(['payment_type_id' => $memoryTypeId])->save();

            return;
        }

        if (! $overwrite && filled($transaction->payment_type_id)) {
            return;
        }

        $keywordTypeId = $this->resolveTypeIdByKeywords($transaction->description);
        if ($keywordTypeId === null) {
            return;
        }

        if ((int) $transaction->payment_type_id === (int) $keywordTypeId) {
            return;
        }

        $transaction->forceFill(['payment_type_id' => $keywordTypeId])->save();
    }

    public function assign(TochkaTransaction $transaction, ?int $paymentTypeId): void
    {
        $transaction->forceFill(['payment_type_id' => $paymentTypeId])->save();
        $this->remember($transaction->description, $paymentTypeId);

        if (filled($transaction->description)) {
            // Проставим тип всем платежам с тем же текстом основания.
            TochkaTransaction::query()
                ->where('description', $transaction->description)
                ->where('id', '!=', $transaction->id)
                ->update(['payment_type_id' => $paymentTypeId]);
        }
    }

    public function classifyUntyped(): int
    {
        $updated = 0;

        TochkaTransaction::query()
            ->whereNull('payment_type_id')
            ->orderBy('id')
            ->each(function (TochkaTransaction $transaction) use (&$updated): void {
                $this->applyToTransaction($transaction, overwrite: false);

                if (filled($transaction->refresh()->payment_type_id)) {
                    $updated++;
                }
            });

        return $updated;
    }
}
