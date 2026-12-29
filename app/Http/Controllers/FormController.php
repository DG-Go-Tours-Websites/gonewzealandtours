<?php

namespace App\Http\Controllers;

use App\Jobs\SyncEnquiryToGhl;
use App\Mail\NewEnquiry;
use App\Models\Enquiry;
use App\Models\Package;
use App\Models\SiteSetting;
use App\Services\Ghl\GhlClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Receives the saved site's Ninja Forms submissions (the survey, quote popup, contact form, newsletter) at /wp-admin/admin-ajax.php,
 * stores them as enquiries for the admin inbox and answers in the format Ninja Forms' script expects.
 * Field names/labels come from resources/mirror-snippets/nf-forms.json (written by `php artisan nz:import`).
 */
class FormController extends Controller
{
    /** form id => ['redirect' => url] or ['message' => html] */
    private const DONE = [
        3 => ['redirect' => '/thank-you/'], 21 => ['redirect' => '/thank-you/'], 23 => ['redirect' => '/thank-you/'],
        1 => ['message' => '<p>Thank you for contacting us. We will be in touch shortly.</p>'],
        4 => ['message' => '<p>Thank you for subscribing!</p>'],
    ];
    /** Which answers each form must have, as the saved site's forms require them (name = first and last name, phone = any one phone field). */
    private const REQUIRED = [1 => ['name', 'email'], 3 => ['name', 'email', 'phone'], 4 => ['email'], 12 => ['name', 'email', 'phone', 'date'], 21 => ['name', 'email', 'phone', 'date'], 23 => ['name', 'email', 'phone', 'date']];
    private const TRACKING = ['UTM Source' => 'utm_source', 'UTM Medium' => 'utm_medium', 'UTM Campaign' => 'utm_campaign', 'UTM Term' => 'utm_term', 'UTM Content' => 'utm_content', 'UTM GCLID' => 'gclid'];

    public function __invoke(Request $request)
    {
        if ($request->input('action') !== 'nf_ajax_submit') {
            return response('0', 400);
        }
        $data = json_decode((string) $request->input('formData'), true);
        $formId = (int) ($data['id'] ?? 0);
        $meta = (json_decode((string) @file_get_contents(resource_path('mirror-snippets/nf-forms.json')), true) ?: [])[$formId] ?? null;
        if (! $data || ! $meta) {
            return response()->json(['errors' => ['form' => ['form' => 'This form is not available.']], 'data' => ['form_id' => (string) $formId, 'errors' => ['form' => ['form' => 'This form is not available.']]]]);
        }

        if ($errors = $this->missing($formId, $meta, (array) ($data['fields'] ?? []))) {
            return response()->json(['errors' => ['fields' => $errors], 'data' => ['form_id' => (string) $formId, 'errors' => ['fields' => $errors], 'fields' => [], 'extra' => [], 'actions' => []], 'last_request' => []]);
        }

        $e = ['form_id' => $formId, 'form_name' => trim(preg_replace('/\s*\|\s*Active$/i', '', (string) $meta['title'])), 'answers' => [], 'tracking' => [], 'consent_given' => false];
        $code = ''; $phones = [];
        foreach ((array) ($data['fields'] ?? []) as $f) {
            $id = (string) ($f['id'] ?? ''); $m = $meta['fields'][$id] ?? null; $value = $f['value'] ?? '';
            if (! $m || is_array($value)) { $value = is_array($value) ? implode(', ', array_map('strval', $value)) : $value; }
            $value = trim(strip_tags((string) $value));
            if (! $m || in_array($m['type'], ['html', 'submit', 'recaptcha', 'hr', 'note'], true) || $value === '') { continue; }
            $label = trim(strip_tags(html_entity_decode($m['label'])));
            if ($m['type'] === 'hidden') {
                if (isset(self::TRACKING[$label])) { $e['tracking'][self::TRACKING[$label]] = $value; }
                elseif ($label === 'URL Source') { $e['tracking']['landing_page'] = $value; }
                continue;
            }
            switch ($m['type']) {
                case 'firstname': $e['first_name'] = $value; break;
                case 'lastname': $e['last_name'] = $value; break;
                case 'email': $e['email'] = strtolower($value); break;
                case 'phone': $phones[] = $value; break;
                case 'date': $e['preferred_date'] = $value; break;
                case 'checkbox':
                    if (in_array($value, ['1', 'on', 'true', 'yes'], true)) {
                        $e['consent_given'] = true; $e['consent_text'] = mb_substr($label, 0, 1500);
                    }
                    break;
                case 'textarea': $e['message'] = $value; break;
                case 'textbox':
                    if (str_contains(strtolower($label), 'first name')) { $e['first_name'] = $value; break; }
                    if (str_contains(strtolower($label), 'last name')) { $e['last_name'] = $value; break; }
                    // no break
                default:
                    if (str_contains(strtolower($label), 'country code')) { $code = $value; break; }
                    $e['answers'][] = ['label' => $label, 'value' => $meta['options'][$id][$value] ?? $value];
            }
        }
        if ($phones) { $e['phone'] = trim(($code ? $code.' ' : '').$phones[0]); }
        if (! ($e['email'] ?? null) && ! ($e['phone'] ?? null)) {
            return response()->json(['errors' => true, 'data' => ['form_id' => (string) $formId, 'errors' => ['fields' => []]]]);
        }
        // Where it was sent from, and which package page (if any)
        $page = (string) ($request->headers->get('referer') ?: ($e['tracking']['landing_page'] ?? ''));
        if (preg_match('~/package/([^/?#]+)~', $page, $pm)) {
            $e['package_name'] = Package::where('slug', $pm[1])->value('title') ?: ucwords(str_replace('-', ' ', $pm[1]));
        }
        $e['answers'] = $e['answers'] ?: null; $e['tracking'] = $e['tracking'] ?: null;
        $e += ['page_url' => mb_substr($page, 0, 1000), 'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
            'ghl_status' => GhlClient::enabled() ? 'pending' : 'off'];
        $enquiry = Enquiry::create($e);

        $this->notify($enquiry);
        if (GhlClient::enabled()) {
            try { SyncEnquiryToGhl::dispatch($enquiry); } catch (\Throwable $x) { Log::error('Could not queue GHL sync: '.$x->getMessage(), ['enquiry_id' => $enquiry->id]); }
        }

        $done = self::DONE[$formId] ?? ['message' => '<p>Thank you.</p>'];
        $actions = isset($done['redirect']) ? ['redirect' => $done['redirect']] : ['success_message' => $done['message']];

        return response()->json(['data' => ['form_id' => (string) $formId, 'errors' => [], 'fields' => [], 'extra' => [], 'actions' => $actions], 'errors' => false, 'last_request' => []]);
    }

    /** @return array<string,array{slug:string,message:string}> field id => error, in the format Ninja Forms' script shows next to the field */
    private function missing(int $formId, array $meta, array $fields): array
    {
        $need = self::REQUIRED[$formId] ?? [];
        $value = [];
        foreach ($fields as $f) {
            $v = $f['value'] ?? '';
            $value[(string) ($f['id'] ?? '')] = trim(strip_tags(is_array($v) ? implode(', ', array_map('strval', $v)) : (string) $v));
        }
        $err = ['slug' => 'required-error', 'message' => 'This is a required field.'];
        $out = [];
        $byType = fn (array $types, ?callable $also = null) => collect($meta['fields'] ?? [])->filter(fn ($m) => in_array($m['type'], $types, true) || ($also && $also($m)))->keys()->map(fn ($k) => (string) $k)->all();
        $nameLabel = fn ($m) => $m['type'] === 'textbox' && preg_match('/^\s*(first|last)\s+name/i', (string) $m['label']);

        if (in_array('name', $need, true)) {
            foreach ($byType(['firstname', 'lastname'], $nameLabel) as $id) {
                if (($value[$id] ?? '') === '') { $out[$id] = $err; }
            }
        }
        if (in_array('email', $need, true)) {
            foreach ($byType(['email']) as $id) {
                if (($value[$id] ?? '') === '' || ! filter_var($value[$id], FILTER_VALIDATE_EMAIL)) { $out[$id] = ['slug' => ($value[$id] ?? '') === '' ? 'required-error' : 'invalid-email', 'message' => ($value[$id] ?? '') === '' ? $err['message'] : 'Please enter a valid email address.']; }
            }
        }
        if (in_array('phone', $need, true)) {
            $ids = $byType(['phone']);
            if ($ids && ! collect($ids)->contains(fn ($id) => ($value[$id] ?? '') !== '')) { $out[$ids[0]] = $err; }
        }
        if (in_array('date', $need, true)) {
            foreach ($byType(['date']) as $id) {
                if (($value[$id] ?? '') === '') { $out[$id] = $err; }
            }
        }

        return $out;
    }

    private function notify(Enquiry $enquiry): void
    {
        $to = array_filter(array_map('trim', explode(',', (string) SiteSetting::get('notification_emails'))));
        if (! $to) { return; }
        try { Mail::to($to)->queue(new NewEnquiry($enquiry)); } catch (\Throwable $x) { Log::error('Enquiry notification failed: '.$x->getMessage(), ['enquiry_id' => $enquiry->id]); }
    }
}
