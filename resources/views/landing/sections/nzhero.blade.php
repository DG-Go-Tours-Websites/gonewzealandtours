{{-- Hero with the survey: first heading line is the H1, the second (if any) the italic underlined line. --}}
@include('partials.gst.survey-hero', [
    'image' => $s['image'] ?? null, 'eyebrow' => null, 'title' => $s['lines'][0] ?? '', 'accent' => $s['lines'][1] ?? null,
    'text' => collect($s['text'] ?? [])->map(fn ($t) => e($t))->implode('<br>'), 'trust' => ['4.9 · 182+ Reviews'], 'h1' => true,
])
