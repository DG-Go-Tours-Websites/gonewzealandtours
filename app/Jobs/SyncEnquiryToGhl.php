<?php

namespace App\Jobs;

use App\Models\Enquiry;
use App\Services\Ghl\GhlClient;
use App\Services\Ghl\GhlPayload;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Upserts the enquirer as a GoHighLevel contact (matched by email).
 * Never blocks or fails the enquiry: it runs after the enquiry is saved, retries with backoff,
 * and records the outcome on the enquiry (ghl_status / ghl_contact_id / ghl_error).
 */
class SyncEnquiryToGhl implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(public Enquiry $enquiry) {}

    /** Seconds to wait between attempts. */
    public function backoff(): array
    {
        return [30, 120, 600, 1800];
    }

    public function handle(GhlClient $ghl): void
    {
        $e = $this->enquiry->fresh();
        if (! $e) {
            return;
        }
        if (! GhlClient::enabled()) {
            $e->update(['ghl_status' => 'off']);

            return;
        }

        try {
            $ids = $ghl->fieldIds();
            $payload = new GhlPayload($e, $ids);
            if ($payload->missingFields()) {
                // Fields may have been created since the cache was filled: refresh once.
                $ids = $ghl->fieldIds(fresh: true);
                $payload = new GhlPayload($e, $ids);
            }
            if ($missing = $payload->missingFields()) {
                Log::warning('GHL custom fields missing (run php artisan ghl:setup): '.implode(', ', $missing), ['enquiry_id' => $e->id]);
            }

            $result = $ghl->upsertContact($payload->contact());
            $contactId = $result['contact']['id'] ?? null;
            if (! $contactId) {
                throw new \RuntimeException('GHL upsert returned no contact id.');
            }

            // First-touch values are written only when the contact does not have them yet.
            if ($first = $payload->firstTouch()) {
                $existing = collect($result['contact']['customFields'] ?? [])->pluck('id')->all();
                $hasFirst = (bool) array_intersect($existing, $payload->firstTouchFieldIds());
                if (($result['new'] ?? false) || ! $hasFirst) {
                    $ghl->updateContact($contactId, ['customFields' => $first]);
                }
            }

            $e->update(['ghl_status' => 'synced', 'ghl_contact_id' => $contactId, 'ghl_error' => null, 'ghl_synced_at' => now()]);
        } catch (\Throwable $ex) {
            $message = $ghl->redact($ex->getMessage());
            Log::error('GHL sync failed: '.$message, ['enquiry_id' => $e->id, 'attempt' => $this->attempts()]);
            $e->update(['ghl_status' => 'pending', 'ghl_error' => mb_substr($message, 0, 1000)]);

            // With a real queue, retry with backoff. With the sync driver (local) there is nothing to retry later.
            if (config('queue.default') !== 'sync' && $this->attempts() < $this->tries) {
                throw $ex;
            }
            $e->update(['ghl_status' => 'failed']);
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->enquiry->update(['ghl_status' => 'failed', 'ghl_error' => mb_substr((new GhlClient)->redact($exception->getMessage()), 0, 1000)]);
    }
}
