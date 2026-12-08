{{-- A write-only secret: the stored value is never printed. Variables: $name, $label, $secrets --}}
<div>
    <label class="a-label" for="{{ $name }}">{{ $label }}</label>
    <input class="a-input" type="password" id="{{ $name }}" name="{{ $name }}" autocomplete="new-password" placeholder="{{ $secrets[$name] === 'not set' ? '' : '•••••••• ('.$secrets[$name].')' }}">
    <p class="mt-1 text-xs text-gray-600">Currently: <strong>{{ $secrets[$name] }}</strong>. Leave empty to keep it.</p>
    @if ($secrets[$name] === 'saved here')
        <label class="mt-1 flex items-center gap-2 text-xs"><input type="checkbox" name="remove[]" value="{{ $name }}"> Remove the saved value</label>
    @endif
</div>
