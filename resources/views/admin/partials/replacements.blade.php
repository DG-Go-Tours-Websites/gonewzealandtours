{{-- Find-and-replace list for one page. $row = Page or Package --}}
@php $rows = old('replacements', $row->replacements ?? []); $rows = array_pad(array_values($rows), count($rows) + 3, ['find' => '', 'replace' => '']); @endphp
<section class="a-card">
    <h2 class="font-semibold">Find and replace on this page</h2>
    <p class="mt-1 text-sm text-gray-600">Change any text on the page: paste the words as they appear on the website into "Find", and what should show instead into "Replace with". It applies to this page only and shows on the website as soon as you save. Leave "Replace with" empty to remove the text. Three blank rows are added each time you open this page.</p>
    <div class="mt-3 space-y-2">
        @foreach ($rows as $i => $r)
            <div class="grid gap-2 md:grid-cols-2">
                <div><label class="sr-only" for="rf{{ $i }}">Find {{ $i + 1 }}</label><textarea class="a-input" id="rf{{ $i }}" name="replacements[{{ $i }}][find]" rows="2" placeholder="Find">{{ $r['find'] ?? '' }}</textarea></div>
                <div><label class="sr-only" for="rr{{ $i }}">Replace with {{ $i + 1 }}</label><textarea class="a-input" id="rr{{ $i }}" name="replacements[{{ $i }}][replace]" rows="2" placeholder="Replace with">{{ $r['replace'] ?? '' }}</textarea></div>
            </div>
        @endforeach
    </div>
</section>
