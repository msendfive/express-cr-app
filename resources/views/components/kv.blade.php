@props(['label', 'full' => false, 'pre' => false])
<div @class(['kv-item', 'full' => $full])><small>{{ $label }}</small><b @class(['pre' => $pre])>{{ $slot }}</b></div>
