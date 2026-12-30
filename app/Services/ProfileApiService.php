<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProfileApiService
{
    /**
     * Mandatory profile fields mapped to their display labels.
     */
    public const MANDATORY_FIELDS = [
        'organisation' => 'Organisation',
        'band' => 'Band',
        'region' => 'Region',
    ];

    /**
     * Fetch the signed-in user's profile from the Profile API, or null when unavailable.
     */
    public function getProfile(): ?array
    {
        $token = Auth::guard('auth0-session')->getCredential()?->getAccessToken();

        if (empty($token)) {
            Log::warning('Profile API: no access token available for the current user.');

            return null;
        }

        try {
            $response = Http::baseUrl(rtrim((string) config('app.profile_api_url'), '/'))
                ->withToken($token)
                ->acceptJson()
                ->connectTimeout(config('app.profile_api_connect_timeout'))
                ->timeout(config('app.profile_api_request_timeout'))
                ->retry(
                    max(1, (int) config('app.profile_api_attempts')),
                    (int) config('app.profile_api_interval'),
                    throw: false,
                )
                ->get('/v2/user/profile');
        } catch (Throwable $e) {
            Log::error('Profile API: request failed.', ['exception' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful() || ! is_array($response->json('data'))) {
            Log::error('Profile API: unexpected response.', ['status' => $response->status()]);

            return null;
        }

        return $response->json('data');
    }

    /**
     * Return the labels of mandatory fields missing from the user's profile.
     * Returns an empty array when the profile is complete or the API is unavailable.
     */
    public function missingMandatoryFields(): array
    {
        if (! config('app.profile_check_enabled') || ! Auth::guard('auth0-session')->check()) {
            return [];
        }

        $profile = $this->getProfile();

        return $profile === null ? [] : $this->findMissingFields($profile);
    }

    public function findMissingFields(array $profile): array
    {
        $present = [
            'organisation' => $this->hasValue($profile['odsOrganisation'] ?? null, ['org_id', 'name'])
                || $this->hasValue($profile['organisationName'] ?? null),
            'band' => $this->hasValue($profile['afcBand'] ?? null, ['id', 'name', 'other']),
            'region' => $this->hasValue($profile['region'] ?? null, ['id', 'name', 'other']),
        ];

        return array_values(array_map(
            fn (string $field) => self::MANDATORY_FIELDS[$field],
            array_keys(array_filter($present, fn (bool $isPresent) => ! $isPresent)),
        ));
    }

    /**
     * Profile API lookup fields are either an object (selected from a list),
     * a string ("other" free text) or null.
     */
    private function hasValue(mixed $value, array $keys = []): bool
    {
        if (is_array($value)) {
            foreach ($keys as $key) {
                if (filled($value[$key] ?? null)) {
                    return true;
                }
            }

            return false;
        }

        return is_string($value) && trim($value) !== '';
    }
}
