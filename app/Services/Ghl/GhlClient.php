<?php

namespace App\Services\Ghl;

use App\Models\SiteSetting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Thin GoHighLevel API v2 client (services.leadconnectorhq.com) using a Private Integration Token.
 * The integration is OFF whenever the token or location ID is empty.
 */
class GhlClient
{
    private const BASE = 'https://services.leadconnectorhq.com';

    private const VERSION = '2021-07-28';

    private const CACHE_KEY = 'ghl_custom_field_ids';

    public static function enabled(): bool
    {
        return filled(self::token()) && filled(self::location());
    }

    /** Admin → Site settings → Integrations wins; the .env value is the fallback. */
    public static function token(): string
    {
        return SiteSetting::secret('ghl_api_token') ?: (string) config('nz.ghl.token');
    }

    public static function location(): string
    {
        return (string) (SiteSetting::get('ghl_location_id') ?: config('nz.ghl.location_id'));
    }

    public function locationId(): string
    {
        return self::location();
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(self::BASE)
            ->withToken(self::token())
            ->withHeaders(['Version' => self::VERSION, 'Accept' => 'application/json'])
            ->acceptJson()->asJson()->timeout(20);
    }

    /** Throws a RuntimeException with a token-free message when the API answers with an error. */
    private function check(Response $response, string $what): Response
    {
        if ($response->failed()) {
            $message = "GHL {$what} failed (HTTP {$response->status()}): ".mb_substr((string) $response->body(), 0, 300);
            throw new \RuntimeException($this->redact($message));
        }

        return $response;
    }

    public function redact(string $text): string
    {
        $token = self::token();

        return $token !== '' ? str_replace($token, '[token]', $text) : $text;
    }

    /** @return array<int,array{id:string,name:string,fieldKey?:string,dataType?:string}> */
    public function listFields(): array
    {
        $response = $this->check($this->http()->get('/locations/'.$this->locationId().'/customFields', ['model' => 'contact']), 'list custom fields');

        return $response->json('customFields', []);
    }

    public function createField(string $name, string $dataType): array
    {
        $response = $this->check($this->http()->post('/locations/'.$this->locationId().'/customFields', [
            'name' => $name, 'dataType' => $dataType, 'model' => 'contact',
        ]), "create custom field \"{$name}\"");

        return $response->json('customField', $response->json());
    }

    /** name => id, cached for an hour. Pass $fresh to rebuild (e.g. after ghl:setup). */
    public function fieldIds(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, 3600, fn () => collect($this->listFields())->pluck('id', 'name')->all());
    }

    public function forgetFieldCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** Creates or updates a contact matched by email. Returns the API JSON (contains `contact` and `new`). */
    public function upsertContact(array $payload): array
    {
        return $this->check($this->http()->post('/contacts/upsert', $payload + ['locationId' => $this->locationId()]), 'upsert contact')->json();
    }

    public function updateContact(string $id, array $payload): array
    {
        return $this->check($this->http()->put('/contacts/'.$id, $payload), 'update contact')->json();
    }

    public function deleteContact(string $id): void
    {
        $this->check($this->http()->delete('/contacts/'.$id), 'delete contact');
    }
}
