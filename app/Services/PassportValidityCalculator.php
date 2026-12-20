<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class PassportValidityCalculator
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function countries(): array
    {
        $rules = config('passport_rules', []);
        unset($rules['meta']);

        $countries = [];
        foreach ($rules as $slug => $rule) {
            if (is_string($slug) && is_array($rule)) {
                $countries[$slug] = $rule;
            }
        }

        return $countries;
    }

    /**
     * @return array<string, mixed>
     */
    public function meta(): array
    {
        $meta = config('passport_rules.meta', []);

        return is_array($meta) ? $meta : [];
    }

    public function hasCountry(string $country): bool
    {
        return array_key_exists($country, $this->countries());
    }

    /**
     * @return array{
     *     country: string,
     *     trip_start: CarbonImmutable,
     *     return_date: CarbonImmutable,
     *     nights: int,
     *     required_valid_through: CarbonImmutable,
     *     recommended_valid_through: CarbonImmutable,
     *     passport_expires_on: CarbonImmutable|null,
     *     status: 'ok'|'warn'|'fail'|null,
     *     days_margin: int|null,
     *     rule: array<string, mixed>
     * }
     */
    public function calculate(
        string $country,
        CarbonInterface $tripStart,
        int $nights,
        ?CarbonInterface $passportExpiresOn = null,
    ): array {
        $rule = $this->countries()[$country] ?? null;
        if (! is_array($rule)) {
            throw new InvalidArgumentException('Unknown passport rule country: '.$country);
        }

        $tripStart = CarbonImmutable::parse($tripStart->toDateString())->startOfDay();
        $returnDate = $tripStart->addDays($nights);
        $required = $this->applyRule($tripStart, $returnDate, $rule);
        $recommended = $this->recommendedThrough($tripStart, $returnDate, $rule, $required);

        $expiresOn = $passportExpiresOn
            ? CarbonImmutable::parse($passportExpiresOn->toDateString())->startOfDay()
            : null;

        $status = null;
        $daysMargin = null;
        if ($expiresOn !== null) {
            $daysMargin = (int) $required->diffInDays($expiresOn, false);
            if ($expiresOn->lt($required)) {
                $status = 'fail';
            } elseif ($expiresOn->lt($recommended)) {
                $status = 'warn';
            } else {
                $status = 'ok';
            }
        }

        return [
            'country' => $country,
            'trip_start' => $tripStart,
            'return_date' => $returnDate,
            'nights' => $nights,
            'required_valid_through' => $required,
            'recommended_valid_through' => $recommended,
            'passport_expires_on' => $expiresOn,
            'status' => $status,
            'days_margin' => $daysMargin,
            'rule' => $rule,
        ];
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    private function applyRule(CarbonImmutable $tripStart, CarbonImmutable $returnDate, array $rule): CarbonImmutable
    {
        $anchorName = (string) ($rule['anchor'] ?? 'entry');
        $anchor = in_array($anchorName, ['return', 'exit'], true) ? $returnDate : $tripStart;

        if (! empty($rule['cover_entire_stay'])) {
            return $anchor;
        }

        if (isset($rule['months'])) {
            return $anchor->addMonthsNoOverflow((int) $rule['months']);
        }

        if (isset($rule['days'])) {
            return $anchor->addDays((int) $rule['days']);
        }

        return $anchor;
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    private function recommendedThrough(
        CarbonImmutable $tripStart,
        CarbonImmutable $returnDate,
        array $rule,
        CarbonImmutable $required,
    ): CarbonImmutable {
        $airlineMonths = (int) ($this->meta()['airline_buffer_months'] ?? 6);
        $recommended = $tripStart->addMonthsNoOverflow($airlineMonths);

        $recommendation = $rule['recommendation'] ?? null;
        if (is_array($recommendation)) {
            $fromRule = $this->applyRule($tripStart, $returnDate, $recommendation);
            if ($fromRule->gt($recommended)) {
                $recommended = $fromRule;
            }
        }

        return $recommended->lt($required) ? $required : $recommended;
    }
}
