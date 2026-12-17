<?php

namespace App\Http\Controllers;

use App\Models\{PrintLog, PrintTemplate, Setting, Shipment};

class ShipmentPrintController extends Controller
{
    /** Halaman cetak lewat browser (HTML + CSS @page). */
    public function show(Shipment $shipment, string $type)
    {
        return view('shipments.print', $this->payload($shipment, $type));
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
