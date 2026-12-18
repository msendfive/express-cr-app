<?php

namespace App\Http\Controllers;

use App\Models\{PrintLog, PrintTemplate, Setting, Shipment};
use Illuminate\Http\Request;

class ShipmentPrintController extends Controller
{
    /** Batas label sekali cetak, supaya halaman cetak tetap ringan. */
    public const MAX_LABELS = 100;

    /** Halaman cetak lewat browser (HTML + CSS @page). */
    public function show(Request $request, Shipment $shipment, string $type)
    {
        $payload = $this->payload($shipment, $type);

        // Label bersusunan (mis. kertas 2 kolom): satu label mengisi satu sel; ?start=N memilih sel awalnya.
        if ($type === 'label' && $payload['template']->isGrid()) {
            return view('shipments.print-labels', [
                'template' => $payload['template'],
                'items' => [['shipment' => $shipment, 'values' => $payload['values']]],
                'start' => (int) $request->query('start', 1),
                'title' => $shipment->transaction_no,
            ]);
        }

        return view('shipments.print', $payload);
    }

    /**
     * Cetak label beberapa pengiriman sekaligus: tiap pengiriman mengisi satu sel, berurutan dari kiri ke kanan
     * lalu ke bawah. Semua label memakai satu template, jadi pengiriman yang dipilih harus punya template label yang sama.
     */
    public function labels(Request $request)
    {
        abort_unless(auth()->user()->can('shipments.print'), 403);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_LABELS],
            'ids.*' => ['integer', 'distinct'],
            'start' => ['nullable', 'integer', 'min:1', 'max:500'],
        ], [
            'ids.required' => 'Pilih minimal satu pengiriman untuk dicetak labelnya.',
            'ids.max' => 'Maksimal '.self::MAX_LABELS.' label sekali cetak.',
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        $found = Shipment::with(['sender.company', 'expedition'])->whereIn('id', $ids)->get()->keyBy('id');
        $shipments = collect($ids)->map(fn ($id) => $found->get($id))->filter()->values(); // urutan sesuai pilihan
        abort_if($shipments->isEmpty(), 404);

        $paper = Setting::get('default_paper', 'A4');
        $templates = $shipments->map(fn (Shipment $s) => PrintTemplate::resolve($s->expedition_id, 'label', $paper, $s->isDirect()));

        if ($templates->map(fn (PrintTemplate $t) => $t->exists ? $t->id : 'bawaan')->unique()->count() > 1) {
            return back()->withErrors(['ids' => 'Pengiriman yang dipilih memakai template label yang berbeda (beda ekspedisi). Pilih pengiriman dengan template label yang sama, atau atur satu template label Default untuk semua ekspedisi.']);
        }

        $user = auth()->user();
        $items = [];
        foreach ($shipments as $s) {
            PrintLog::create([
                'shipment_id' => $s->id,
                'type' => 'label',
                'printed_by' => auth()->id(),
                'printed_at' => now(),
            ]);

            $company = $s->companyOrDefault();
            $items[] = [
                'shipment' => $s,
                'values' => PrintTemplate::values($s, $company, $company?->originCode() ?? Setting::get('origin_code'), $user->name ?: $user->username),
            ];
        }

        return view('shipments.print-labels', [
            'template' => $templates->first(),
            'items' => $items,
            'start' => (int) ($data['start'] ?? 1),
            'title' => count($items).' label',
        ]);
    }

    /** Cek izin, catat riwayat cetak, lalu kumpulkan template + isian. */
    private function payload(Shipment $shipment, string $type): array
    {
        abort_unless(auth()->user()->can('shipments.print'), 403);

        PrintLog::create([
            'shipment_id' => $shipment->id,
            'type' => $type,
            'printed_by' => auth()->id(),
            'printed_at' => now(),
        ]);

        $shipment->load(['sender.company', 'expedition']);
        $company = $shipment->companyOrDefault(); // kop mengikuti perusahaan milik Pengirim
        $user = auth()->user();

        return [
            'shipment' => $shipment,
            'type' => $type,
            // Template ekspedisi pengiriman ini (kiriman antar langsung: template Antar Langsung), lalu template default, lalu tata letak bawaan.
            'template' => PrintTemplate::resolve($shipment->expedition_id, $type, Setting::get('default_paper', 'A4'), $shipment->isDirect()),
            'values' => PrintTemplate::values($shipment, $company, $company?->originCode() ?? Setting::get('origin_code'), $user->name ?: $user->username),
        ];
    }
}
