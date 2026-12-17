@extends('layouts.app')
@section('title', $m['title'])
@section('crumb', 'Master · '.$m['title'].' · '.($row ? 'Ubah' : 'Baru'))
@section('content')
@php
    // Bagian form: kunci 'group' pada fields() di controller; tanpa 'group' semua masuk satu bagian tanpa judul.
    $sections = collect($m['fields'])->groupBy(fn ($f) => $f['group'] ?? '');
@endphp
<x-page-head :title="$m['title'].' — '.($row ? 'Ubah' : 'Baru')" :back="route($m['route'].'.index')" />
<form method="POST" action="{{ $row ? route($m['route'].'.update', $row->id) : route($m['route'].'.store') }}" class="panel narrow">
    @csrf
    @if ($row) @method('PUT') @endif
    @foreach ($sections as $title => $fields)
        <div class="form-section">
            @if ($title !== '')<h2 class="form-title">{{ $title }}</h2>@endif
            <div class="form-grid">
                @foreach ($fields as $f)
                    @php
                        $val = old($f['name'], $values[$f['name']] ?? null);
                        $full = in_array($f['type'], ['textarea', 'checkbox']) || ($f['full'] ?? false);
                    @endphp
                    <div class="field {{ $full ? 'full' : '' }}">
                        @if ($f['type'] === 'checkbox')
                            <label class="check"><input type="checkbox" name="{{ $f['name'] }}" value="1" @checked($val)> {{ $f['label'] }}</label>
                        @else
                            <label>{{ $f['label'] }}</label>
                            @if ($f['type'] === 'textarea')
                                <textarea class="textarea" name="{{ $f['name'] }}" rows="3">{{ $val }}</textarea>
                            @elseif ($f['type'] === 'select')
                                <select class="select" name="{{ $f['name'] }}">
                                    @unless ($f['required'] ?? false)<option value="">-</option>@endunless
                                    @foreach ($f['options'] as $k => $label)
                                        <option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input class="input" type="{{ $f['type'] }}" @if($f['type'] === 'number') step="any" @endif name="{{ $f['name'] }}" value="{{ $val }}">
                            @endif
                            @if (! empty($f['hint']))<div class="hint">{{ $f['hint'] }}</div>@endif
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
    @if ($row)
        @include('partials.audit-bar', ['record' => $row])
    @endif
    <x-form-actions :cancel="route($m['route'].'.index')" />
</form>
@endsection
