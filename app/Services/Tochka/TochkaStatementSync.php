<?php

namespace App\Services\Tochka;

use App\Models\TochkaTransaction;
use App\Services\Finance\PaymentTypeClassifier;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class TochkaStatementSync
{
    public function __construct(
        private TochkaClient $client,
        private PaymentTypeClassifier $classifier,
    ) {}

    /**
     * @return array{imported: int, credits: int, debits: int, classified: int, accountId: string}
     */
    public function sync(?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        $accountId = $this->resolveAccountId();
        $from ??= now()->subDays(30)->startOfDay();
        $to ??= now()->endOfDay();

        $init = $this->client->initStatement(
            $accountId,
            $from->toDateString(),
            $to->toDateString(),
        );

        $statement = $this->client->waitForStatement($init['accountId'], $init['statementId']);
        $transactions = $statement['Transaction'] ?? [];
        if (! is_array($transactions)) {
            $transactions = [];
        }

        $imported = 0;
        $credits = 0;
        $debits = 0;

        foreach ($transactions as $row) {
            if (! is_array($row)) {
                continue;
            }

            $saved = $this->upsertTransaction($accountId, $row);
            if (! $saved) {
                continue;
            }

            $imported++;
            if ($saved->direction === TochkaTransaction::DIRECTION_CREDIT) {
                $credits++;
            } else {
                $debits++;
            }
        }

        // Добиваем все платежи без типа (в т.ч. старые, если добавили ключевые слова).
        $classified = $this->classifier->classifyUntyped();

        return [
            'imported' => $imported,
            'credits' => $credits,
            'debits' => $debits,
            'classified' => $classified,
            'accountId' => $accountId,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function upsertTransaction(string $accountId, array $row): ?TochkaTransaction
    {
        $transactionId = (string) ($row['transactionId'] ?? $row['paymentId'] ?? '');
        if ($transactionId === '') {
            return null;
        }

        $indicator = strtolower((string) ($row['creditDebitIndicator'] ?? ''));
        $direction = $indicator === 'debit'
            ? TochkaTransaction::DIRECTION_DEBIT
            : TochkaTransaction::DIRECTION_CREDIT;

        $amount = (float) data_get($row, 'Amount.amount', data_get($row, 'amount', 0));
        $currency = (string) data_get($row, 'Amount.currency', data_get($row, 'currency', 'RUB'));
        $documentDate = $row['documentProcessDate'] ?? $row['bookingDateTime'] ?? null;

        $counterparty = $direction === TochkaTransaction::DIRECTION_CREDIT
            ? ($row['DebtorParty'] ?? [])
            : ($row['CreditorParty'] ?? []);

        $description = $row['description'] ?? null;

        $transaction = TochkaTransaction::query()->updateOrCreate(
            ['transaction_id' => $transactionId],
            [
                'payment_id' => $row['paymentId'] ?? null,
                'account_id' => $accountId,
                'direction' => $direction,
                'status' => $row['status'] ?? null,
                'amount' => $amount,
                'currency' => $currency ?: 'RUB',
                'document_number' => isset($row['documentNumber']) ? (string) $row['documentNumber'] : null,
                'document_date' => filled($documentDate) ? Carbon::parse((string) $documentDate)->toDateString() : null,
                'description' => $description,
                'counterparty_name' => is_array($counterparty) ? ($counterparty['name'] ?? null) : null,
                'counterparty_inn' => is_array($counterparty) ? ($counterparty['inn'] ?? null) : null,
                'payload' => $row,
                'synced_at' => now(),
            ],
        );

        // Память по основанию перезаписывает; ключевые слова — только если тип ещё не задан.
        $this->classifier->applyToTransaction($transaction, overwrite: false);

        return $transaction;
    }

    private function resolveAccountId(): string
    {
        $accountId = $this->client->accountId();
        if (filled($accountId)) {
            return $accountId;
        }

        $accounts = $this->client->accounts();
        foreach ($accounts as $account) {
            $id = $account['accountId'] ?? null;
            $status = strtolower((string) ($account['status'] ?? ''));
            if (filled($id) && ($status === '' || $status === 'enabled')) {
                return (string) $id;
            }
        }

        throw new TochkaException('Не найден счёт. Укажите accountId в настройках или выдайте ReadAccountsBasic.');
    }
}
