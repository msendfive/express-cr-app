<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeliveryMode;
use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, Expedition, PrintTemplate, Setting, Shipment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PrintTemplateController extends Controller
{
    private const DEFAULT_LABEL = 'Default (semua ekspedisi)';
    private const DIRECT_LABEL = 'Antar Langsung';

    private function allow(string $permission): void
    {
        abort_unless(auth()->user()->can($permission), 403);
    }

    public function index(Request $request)
    {
        $this->allow('templates.view');

        $t = $request->query('type');
        $type = is_string($t) && isset(PrintTemplate::TYPES[$t]) ? $t : 'form';

        $expeditions = Expedition::orderBy('name')->get(['id', 'code', 'name']);

        // Cakupan: "default" (semua ekspedisi), "direct" (Antar Langsung, tanpa ekspedisi), atau satu ekspedisi. Awalnya default.
        $isDirect = $request->query('expedition_id') === 'direct';
        $expedition = $isDirect ? null : $expeditions->firstWhere('id', (int) $request->query('expedition_id'));
        $isDefault = $expedition === null && ! $isDirect;
        $scopeKey = $isDirect ? 'direct' : ($expedition?->id ?? 'default');

        $default = PrintTemplate::default($type);
        $own = $isDirect ? PrintTemplate::direct($type) : ($isDefault ? $default : PrintTemplate::where('expedition_id', $expedition->id)->where('type', $type)->first());

        // Ekspedisi tanpa template sendiri memakai template default (bila ada), kalau tidak tata letak bawaan.
        $template = $own ?? $default ?? PrintTemplate::blank($type, Setting::get('default_paper', 'A4'));
        $fields = $template->fieldsResolved();
        $configured = PrintTemplate::query()
            ->when($expedition, fn ($q) => $q->where('expedition_id', $expedition->id), fn ($q) => $q->whereNull('expedition_id')->where('for_direct', $isDirect))
            ->pluck('type')->all();

        // Pratinjau memakai pengiriman terakhir (milik ekspedisi ini, atau terakhir secara umum); belum ada = data contoh.
        $shipment = Shipment::with(['sender.company', 'expedition', 'contact'])
            ->when($expedition, fn ($q) => $q->where('expedition_id', $expedition->id))
            ->when($isDirect, fn ($q) => $q->where('delivery_mode', DeliveryMode::Direct->value))
            ->latest('id')->first();
        $company = $shipment?->companyOrDefault();
        $values = $shipment
            ? PrintTemplate::values($shipment, $company, $company?->originCode() ?? Setting::get('origin_code'), auth()->user()->name ?: auth()->user()->username)
            : PrintTemplate::dummyValues();

        // Ekspedisi yang punya template sendiri untuk jenis ini (akan ditimpa bila default diterapkan ke semua).
        $overrides = $isDefault
            ? Expedition::whereIn('id', PrintTemplate::whereNotNull('expedition_id')->where('type', $type)->pluck('expedition_id'))->orderBy('name')->pluck('name')->all()
            : [];

        // Gambar latar milik template yang sedang ditampilkan (ekspedisi tanpa template sendiri melihat latar default).
        $backgroundUrl = $template->exists && $template->background_path
            ? route('print-templates.background', ['printTemplate' => $template->id, 'v' => $template->updated_at?->timestamp])
            : null;

        return view('print-templates.index', [
            'expeditions' => $expeditions, 'expedition' => $expedition, 'isDefault' => $isDefault, 'isDirect' => $isDirect, 'scopeKey' => $scopeKey, 'type' => $type,
            'template' => $template, 'fields' => $fields, 'configured' => $configured, 'values' => $values,
            'isSaved' => $own !== null, 'hasDefault' => $default !== null, 'overrides' => $overrides, 'backgroundUrl' => $backgroundUrl,
        ]);
    }

    /** Kirim gambar latar template (file privat, hanya untuk yang boleh melihat template). */
    public function background(PrintTemplate $printTemplate)
    {
        $this->allow('templates.view');

        $path = $printTemplate->background_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    public function update(Request $request, Expedition $expedition, string $type)
    {
        return $this->save($request, $expedition, $type);
    }

    public function updateDefault(Request $request, string $type)
    {
        return $this->save($request, null, $type);
    }

    public function updateDirect(Request $request, string $type)
    {
        return $this->save($request, null, $type, true);
    }

    public function destroyDirect(string $type)
    {
        return $this->remove(null, $type, true);
    }

    public function destroy(Expedition $expedition, string $type)
    {
        return $this->remove($expedition, $type);
    }

    public function destroyDefault(string $type)
    {
        return $this->remove(null, $type);
    }

    /** Simpan template untuk satu ekspedisi, atau Antar Langsung ($direct), atau default semua ekspedisi bila keduanya kosong. */
    private function save(Request $request, ?Expedition $expedition, string $type, bool $direct = false)
    {
        $this->allow('templates.manage');

        $data = $request->validate([
            'paper' => ['required', Rule::in(array_keys(PrintTemplate::PAPERS))],
            'orientation' => ['required', Rule::in(['portrait', 'landscape'])],
            'width_mm' => ['nullable', 'required_if:paper,Custom', 'numeric', 'between:20,1000'],
            'height_mm' => ['nullable', 'required_if:paper,Custom', 'numeric', 'between:20,1000'],
            'offset_x' => ['required', 'numeric', 'between:-50,50'],
            'offset_y' => ['required', 'numeric', 'between:-50,50'],
            'fields' => ['required', 'array'],
            'fields.*.x' => ['required', 'numeric', 'between:0,1000'],
            'fields.*.y' => ['required', 'numeric', 'between:0,1000'],
            'fields.*.w' => ['required', 'numeric', 'between:5,1000'],
            'fields.*.size' => ['required', 'numeric', 'between:5,48'],
            'background' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'sheet_cols' => ['nullable', 'integer', 'between:1,6'],
            'sheet_rows' => ['nullable', 'integer', 'between:1,30'],
            'gap_x' => ['nullable', 'numeric', 'between:0,50'],
            'gap_y' => ['nullable', 'numeric', 'between:0,50'],
            'margin_left' => ['nullable', 'numeric', 'between:0,100'],
            'margin_top' => ['nullable', 'numeric', 'between:0,100'],
            'sheet_page' => ['nullable', Rule::in(array_keys(PrintTemplate::SHEET_PAGES))],
        ], [
            'background.max' => 'Gambar latar maksimal 2 MB.',
            'background.mimes' => 'Gambar latar harus berformat JPG, PNG, atau WebP.',
            'background.uploaded' => 'Gambar latar gagal diunggah. Perkecil ukurannya (maks. 2 MB) lalu coba lagi.',
        ], [
            'width_mm' => 'Lebar kertas', 'height_mm' => 'Tinggi kertas',
            'offset_x' => 'Geser horizontal', 'offset_y' => 'Geser vertikal',
            'sheet_cols' => 'Label per baris', 'sheet_rows' => 'Baris per lembar',
            'gap_x' => 'Jarak antar kolom', 'gap_y' => 'Jarak antar baris',
            'margin_left' => 'Margin kiri', 'margin_top' => 'Margin atas', 'sheet_page' => 'Ukuran lembar',
        ]);

        $fields = [];
        foreach (array_keys(PrintTemplate::layout($type)) as $key) {
            $in = $data['fields'][$key] ?? null;
            if ($in === null) {
                continue;
            }
            $fields[$key] = [
                'on' => $request->boolean("fields.$key.on"),
                'x' => round((float) $in['x'], 1), 'y' => round((float) $in['y'], 1),
                'w' => round((float) $in['w'], 1), 'size' => round((float) $in['size'], 1),
                'bold' => $request->boolean("fields.$key.bold"),
            ];
        }

        $custom = $data['paper'] === 'Custom';

        // Susunan lembar hanya untuk label; jenis lain selalu satu per halaman.
        $sheet = $type === 'label' ? [
            'sheet_cols' => (int) ($data['sheet_cols'] ?? 1), 'sheet_rows' => (int) ($data['sheet_rows'] ?? 1),
            'gap_x' => round((float) ($data['gap_x'] ?? 0), 1), 'gap_y' => round((float) ($data['gap_y'] ?? 0), 1),
            'margin_left' => round((float) ($data['margin_left'] ?? 0), 1), 'margin_top' => round((float) ($data['margin_top'] ?? 0), 1),
            'sheet_page' => $data['sheet_page'] ?? 'auto',
        ] : [
            'sheet_cols' => 1, 'sheet_rows' => 1, 'gap_x' => 0, 'gap_y' => 0, 'margin_left' => 0, 'margin_top' => 0, 'sheet_page' => 'auto',
        ];

        $probe = new PrintTemplate([
            'type' => $type, 'paper' => $data['paper'], 'orientation' => $data['orientation'],
            'width_mm' => $custom ? $data['width_mm'] : null, 'height_mm' => $custom ? $data['height_mm'] : null,
        ] + $sheet);
        if ($probe->isGrid() && $probe->sheet_page === 'A4') {
            [$fw, $fh] = $probe->footprint();
            if ($fw > 210.05 || $fh > 297.05) {
                return back()->withInput()->withErrors(['sheet_page' => "Susunan label ({$fw} × {$fh} mm) melebihi kertas A4 (210 × 297 mm). Kurangi jumlah kolom/baris, jarak, atau margin."]);
            }
        }

        $applyAll = $expedition === null && ! $direct && $request->boolean('apply_all');
        $reset = 0;

        // Gambar latar: unggahan baru menggantikan yang lama; "hapus" mengosongkan; selain itu tetap.
        // Ekspedisi yang belum punya template sendiri melihat latar default, jadi template barunya ikut menyalin latar itu.
        $existing = PrintTemplate::query()->where('expedition_id', $expedition?->id)->where('for_direct', $direct)->where('type', $type)->first();
        $bg = $existing?->background_path;
        $trash = [];
        if ($request->hasFile('background')) {
            if ($bg !== null) {
                $trash[] = $bg;
            }
            $bg = $request->file('background')->store('print-backgrounds', 'local');
        } elseif ($request->boolean('remove_background')) {
            if ($bg !== null) {
                $trash[] = $bg;
            }
            $bg = null;
        } elseif ($existing === null && ($expedition !== null || $direct)) {
            $inherit = PrintTemplate::default($type)?->background_path;
            if ($inherit && Storage::disk('local')->exists($inherit)) {
                $bg = 'print-backgrounds/'.Str::uuid().'.'.pathinfo($inherit, PATHINFO_EXTENSION);
                Storage::disk('local')->copy($inherit, $bg);
            }
        }

        DB::transaction(function () use ($expedition, $direct, $type, $data, $custom, $request, $fields, $sheet, $applyAll, $bg, &$reset, &$trash) {
            PrintTemplate::updateOrCreate(
                ['expedition_id' => $expedition?->id, 'for_direct' => $direct, 'type' => $type],
                [
                    'paper' => $data['paper'], 'orientation' => $data['orientation'],
                    'width_mm' => $custom ? $data['width_mm'] : null, 'height_mm' => $custom ? $data['height_mm'] : null,
                    'offset_x' => $data['offset_x'], 'offset_y' => $data['offset_y'],
                    'with_captions' => $request->boolean('with_captions'),
                    'fields' => $fields,
                    'background_path' => $bg,
                ] + $sheet,
            );

            // Terapkan ke semua ekspedisi: buang template khusus ekspedisi (jenis ini) supaya semuanya mengikuti default.
            if ($applyAll) {
                $others = PrintTemplate::whereNotNull('expedition_id')->where('type', $type);
                $trash = array_merge($trash, $others->pluck('background_path')->filter()->all());
                $reset = $others->delete();
            }
        });

        Storage::disk('local')->delete($trash);

        $label = PrintTemplate::TYPES[$type];
        $scope = $expedition?->name ?? ($direct ? self::DIRECT_LABEL : self::DEFAULT_LABEL);
        $extra = $reset > 0 ? " dan diterapkan ke semua ekspedisi ({$reset} template khusus ekspedisi diganti)" : '';
        ActivityLog::record(null, 'settings_updated', "Template cetak {$label} {$scope} disimpan{$extra}", ['expedition' => $expedition?->code ?? ($direct ? 'direct' : 'default'), 'type' => $type, 'applied_all' => $applyAll, 'reset' => $reset]);

        return redirect()->route('print-templates.index', ['expedition_id' => $expedition?->id ?? ($direct ? 'direct' : 'default'), 'type' => $type])
            ->with('ok', "Template {$label} {$scope} disimpan".($applyAll ? ($reset > 0 ? " dan diterapkan ke semua ekspedisi ({$reset} template khusus ekspedisi diganti)." : ' dan berlaku untuk semua ekspedisi.') : '.'));
    }

    /** Hapus template satu ekspedisi (kembali ke default/bawaan) atau template default (kembali ke bawaan). */
    private function remove(?Expedition $expedition, string $type, bool $direct = false)
    {
        $this->allow('templates.manage');

        $rows = PrintTemplate::query()
            ->when($expedition, fn ($q) => $q->where('expedition_id', $expedition->id), fn ($q) => $q->whereNull('expedition_id')->where('for_direct', $direct))
            ->where('type', $type)->get();
        PrintTemplate::whereIn('id', $rows->pluck('id'))->delete();
        Storage::disk('local')->delete($rows->pluck('background_path')->filter()->all());

        $label = PrintTemplate::TYPES[$type];
        $scope = $expedition?->name ?? ($direct ? self::DIRECT_LABEL : self::DEFAULT_LABEL);
        $to = ($expedition || $direct) && PrintTemplate::default($type) ? 'template default' : 'tata letak bawaan';
        ActivityLog::record(null, 'settings_updated', "Template cetak {$label} {$scope} dikembalikan ke {$to}", ['expedition' => $expedition?->code ?? ($direct ? 'direct' : 'default'), 'type' => $type]);

        return redirect()->route('print-templates.index', ['expedition_id' => $expedition?->id ?? ($direct ? 'direct' : 'default'), 'type' => $type])
            ->with('ok', "Template {$label} {$scope} dikembalikan ke {$to}.");
    }
}
