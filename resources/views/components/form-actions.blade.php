@props(['cancel' => null, 'submit' => 'Simpan'])
<div class="form-actions">
    <button class="btn btn-solid">{{ $submit }}</button>
    @if ($cancel)<a href="{{ $cancel }}" class="btn btn-outline">Batal</a>@endif
    {{ $slot }}
</div>
