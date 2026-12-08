<?php

namespace App\Services\Ghl;

use App\Models\Enquiry;
use App\Models\SiteSetting;

/**
 * What we send to GoHighLevel for one enquiry. Standard fields plus custom fields that exist in GHL (matched by exact name,
 * created with `php artisan ghl:setup`). Every sync sends the tracking values of this submission.
 */
class GhlPayload
{
    /** @param array<string,string> $ids field name => GHL field id */
    public function __construct(private Enquiry $enquiry, private array $ids) {}

    public function contact(): array
    {
        $e = $this->enquiry;
        $brand = SiteSetting::get('brand_name', 'Go New Zealand Tours');
        $tags = array_values(array_filter([$brand, 'Source: '.(($e->tracking['utm_source'] ?? '') ?: 'direct'), $e->package_name ? 'Package: '.$e->package_name : null, $e->form_name]));

        return array_filter([
            'firstName' => $e->first_name, 'lastName' => $e->last_name, 'email' => $e->email, 'phone' => $e->phone,
            'source' => $brand.' website', 'tags' => $tags, 'customFields' => $this->fields($this->values()),
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** First-touch values are not tracked on this site (one touch per submission), so nothing is sent separately. */
    public function firstTouch(): array { return []; }

    public function firstTouchFieldIds(): array { return []; }

    /** @return array<string,string> */
    private function values(): array
    {
        $e = $this->enquiry;
        $v = [
            GhlFields::PREFERRED_DATE => $e->preferred_date, GhlFields::SPECIAL_REQUEST => $e->message, GhlFields::PACKAGE => $e->package_name,
            GhlFields::FORM_NAME => $e->form_name, GhlFields::CONSENT_GIVEN => $e->consent_given ? 'Yes' : 'No', GhlFields::CONSENT_AT => $e->created_at?->toIso8601String(),
            GhlFields::QUIZ_FULL => collect($e->answers ?? [])->map(fn ($a) => $a['label'].': '.$a['value'])->implode("\n"),
        ];
        foreach (array_keys(GhlFields::TRACKING) as $key) {
            if (filled($e->tracking[$key] ?? null)) {
                $v[GhlFields::trackingName($key, 'last')] = (string) $e->tracking[$key];
            }
        }

        return $v;
    }

    private function fields(array $values): array
    {
        $list = [];
        foreach ($values as $name => $value) {
            if (filled($value) && isset($this->ids[$name])) {
                $list[] = ['id' => $this->ids[$name], 'field_value' => (string) $value];
            }
        }

        return $list;
    }

    public function missingFields(): array
    {
        return array_values(array_filter(array_keys(array_filter($this->values(), fn ($x) => filled($x))), fn ($n) => ! isset($this->ids[$n])));
    }
}
