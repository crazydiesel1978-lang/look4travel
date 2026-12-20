<?php

namespace App\Http\Controllers;

use App\Services\PassportValidityCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PassportCheckController extends Controller
{
    public function show(Request $request, PassportValidityCalculator $calculator, ?string $country = null): View|RedirectResponse
    {
        $countries = $calculator->countries();
        $guides = config('country_entry_guides', []);
        $meta = $calculator->meta();

        if ($country !== null && ! isset($countries[$country])) {
            throw new NotFoundHttpException;
        }

        $queryCountry = trim((string) $request->query('country', ''));

        if ($country !== null && $queryCountry !== '' && $queryCountry !== $country && isset($countries[$queryCountry])) {
            return redirect()->to($this->countryUrl($queryCountry, $request->query()));
        }

        $selectedCountry = $country ?? ($queryCountry !== '' ? $queryCountry : '');

        $calculating = $request->filled('trip_start')
            || $request->filled('nights')
            || $request->filled('passport_expires_on');

        $input = [
            'country' => $selectedCountry,
            'trip_start' => (string) $request->query('trip_start', ''),
            'nights' => (string) $request->query('nights', ''),
            'passport_expires_on' => (string) $request->query('passport_expires_on', ''),
        ];

        $result = null;
        $errors = null;

        if ($calculating) {
            $validator = Validator::make(
                [
                    'country' => $selectedCountry !== '' ? $selectedCountry : $queryCountry,
                    'trip_start' => $request->query('trip_start'),
                    'nights' => $request->query('nights'),
                    'passport_expires_on' => $request->query('passport_expires_on'),
                ],
                [
                    'country' => ['required', 'string', Rule::in(array_keys($countries))],
                    'trip_start' => ['required', 'date', 'after_or_equal:today'],
                    'nights' => ['required', 'integer', 'min:1', 'max:365'],
                    'passport_expires_on' => ['nullable', 'date'],
                ],
                [
                    'country.required' => 'Выберите страну поездки.',
                    'country.in' => 'Этой страны пока нет в калькуляторе. Выберите направление из списка.',
                    'trip_start.required' => 'Укажите дату начала поездки.',
                    'trip_start.date' => 'Укажите дату начала поездки в формате даты.',
                    'trip_start.after_or_equal' => 'Дата начала поездки не может быть в прошлом.',
                    'nights.required' => 'Укажите число ночей.',
                    'nights.integer' => 'Число ночей должно быть целым.',
                    'nights.min' => 'Число ночей должно быть от 1 до 365.',
                    'nights.max' => 'Число ночей должно быть от 1 до 365.',
                    'passport_expires_on.date' => 'Укажите дату окончания паспорта в формате даты.',
                ],
            );

            if ($validator->fails()) {
                $errors = $validator->errors();
            } else {
                $validated = $validator->validated();
                $selectedCountry = (string) $validated['country'];
                $input['country'] = $selectedCountry;
                $expires = filled($validated['passport_expires_on'] ?? null)
                    ? CarbonImmutable::parse((string) $validated['passport_expires_on'])
                    : null;

                $result = $calculator->calculate(
                    $selectedCountry,
                    CarbonImmutable::parse((string) $validated['trip_start']),
                    (int) $validated['nights'],
                    $expires,
                );
            }
        } elseif ($selectedCountry !== '' && ! isset($countries[$selectedCountry])) {
            $selectedCountry = '';
            $input['country'] = '';
        }

        $guide = $selectedCountry !== '' ? ($guides[$selectedCountry] ?? null) : null;
        $pagePath = $country
            ? '/poleznye-ssylki/proverka-pasporta/'.$country
            : '/poleznye-ssylki/proverka-pasporta';

        $view = view('pages.passport-check', [
            'countries' => $countries,
            'guides' => $guides,
            'meta' => $meta,
            'selectedCountry' => $selectedCountry,
            'guide' => is_array($guide) ? $guide : null,
            'input' => $input,
            'result' => $result,
            'pagePath' => $pagePath,
            'calculating' => $calculating,
        ]);

        return $errors ? $view->withErrors($errors) : $view;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function countryUrl(string $country, array $query): string
    {
        unset($query['country']);

        $url = '/poleznye-ssylki/proverka-pasporta/'.$country;
        $filtered = array_filter(
            $query,
            static fn ($value) => $value !== null && $value !== '',
        );

        return $filtered === [] ? $url : $url.'?'.http_build_query($filtered);
    }
}
