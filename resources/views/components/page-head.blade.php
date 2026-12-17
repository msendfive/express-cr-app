@props(['title', 'sub' => null, 'back' => null])
<div class="page-head">
    <div>
        @if ($back)<a href="{{ $back }}" class="back-link"><x-icon name="chevron-left" :size="14" /> Kembali</a>@endif
        <h1 class="page-title">{{ $title }}</h1>
        @if ($sub)<p class="page-sub">{{ $sub }}</p>@endif
        @isset($meta)<p class="page-sub">{{ $meta }}</p>@endisset
    </div>
    @if (! $slot->isEmpty())<div class="btn-row">{{ $slot }}</div>@endif
</div>
