<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Http\Request;

class EnquiryController extends Controller
{
    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted', 'won' => 'Won', 'lost' => 'Lost'];

    private function filtered(Request $request)
    {
        return Enquiry::query()
            ->when($request->query('q'), function ($q, $term) {
                $q->where(fn ($w) => $w->where('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")->orWhere('package_name', 'like', "%{$term}%"));
            })
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('form'), fn ($q, $f) => $q->where('form_name', $f))
            ->when($request->query('source'), fn ($q, $s) => $q->where('tracking->utm_source', $s))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest();
    }

    public function index(Request $request)
    {
        return view('admin.enquiries.index', [
            'enquiries' => $this->filtered($request)->paginate(20)->withQueryString(),
            'statuses' => self::STATUSES,
            'forms' => Enquiry::query()->distinct()->orderBy('form_name')->pluck('form_name'),
        ]);
    }

    public function show(Enquiry $enquiry)
    {
        return view('admin.enquiries.show', ['enquiry' => $enquiry, 'statuses' => self::STATUSES]);
    }

    public function update(Request $request, Enquiry $enquiry)
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(self::STATUSES))],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $enquiry->update($data);

        return back()->with('status', 'Enquiry updated.');
    }

    /** Re-queue the GoHighLevel sync for one enquiry. */
    public function retryGhl(Enquiry $enquiry)
    {
        if (! \App\Services\Ghl\GhlClient::enabled()) {
            return back()->withErrors(['ghl' => 'GoHighLevel is off: add the API token and location id under Site settings -> Integrations first.']);
        }
        $enquiry->update(['ghl_status' => 'pending', 'ghl_error' => null]);
        \App\Jobs\SyncEnquiryToGhl::dispatch($enquiry);

        return back()->with('status', 'GoHighLevel sync queued again. Refresh to see the result.');
    }

    public function destroy(Enquiry $enquiry)
    {
        $enquiry->delete();

        return redirect()->route('admin.enquiries.index')->with('status', 'Enquiry deleted.');
    }

    /** CSV export of the current filter. Cells starting with = + - @ are prefixed to block spreadsheet formula injection. */
    public function export(Request $request)
    {
        $safe = fn ($v) => is_string($v) && $v !== '' && str_contains('=+-@', $v[0]) ? "'".$v : $v;

        return response()->streamDownload(function () use ($request, $safe) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Date', 'Status', 'Form', 'First name', 'Last name', 'Email', 'Phone', 'Package', 'Preferred date', 'Message', 'Answers', 'utm_source', 'utm_medium', 'utm_campaign', 'gclid', 'Consent', 'IP', 'Page']);
            $this->filtered($request)->chunk(200, function ($rows) use ($out, $safe) {
                foreach ($rows as $e) {
                    $answers = collect($e->answers ?? [])->map(fn ($a) => $a['label'].': '.$a['value'])->implode(' | ');
                    fputcsv($out, array_map($safe, [
                        $e->id, $e->created_at, $e->status, $e->form_name, $e->first_name, $e->last_name, $e->email, $e->phone,
                        $e->package_name, $e->preferred_date, $e->message, $answers,
                        $e->tracking['utm_source'] ?? '', $e->tracking['utm_medium'] ?? '', $e->tracking['utm_campaign'] ?? '', $e->tracking['gclid'] ?? '',
                        $e->consent_given ? 'yes' : 'no', $e->ip_address, $e->page_url,
                    ]));
                }
            });
            fclose($out);
        }, 'enquiries-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
