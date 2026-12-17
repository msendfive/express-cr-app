<?php

namespace App\Http\Requests;

use App\Enums\{DeliveryMode, ItemType, PaymentMethod, ServiceType};
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('shipment') ? 'shipments.update' : 'shipments.create');
    }

    /** Cara kirim kosong = via ekspedisi. Antar langsung: ekspedisi dan resi dikosongkan, apa pun yang terkirim. */
    protected function prepareForValidation(): void
    {
        $mode = $this->input('delivery_mode') ?: DeliveryMode::Expedition->value;
        $data = ['delivery_mode' => $mode];

        if ($mode === DeliveryMode::Direct->value) {
            $data += ['expedition_id' => null, 'tracking_no' => null];
        }

        $this->merge($data);
    }

    public function rules(): array
    {
        $current = $this->route('shipment');
        $viaExpedition = $this->input('delivery_mode') !== DeliveryMode::Direct->value;

        return [
            'transaction_date' => ['required', 'date'],
            'service_type' => ['required', Rule::enum(ServiceType::class)],
            'contact_id' => ['required', Rule::exists('contacts', 'id')->where('is_active', true)],
            'recipient_name' => ['required', 'string', 'max:150'],
            'recipient_address' => ['required', 'string'],
            'recipient_phone' => ['nullable', 'string', 'max:100'],
            'recipient_email' => ['nullable', 'string', 'max:150'],
            'recipient_contact' => ['nullable', 'string', 'max:150'],
            'sender_id' => ['required', Rule::exists('senders', 'id')->where('is_active', true)],
            'delivery_mode' => ['required', Rule::enum(DeliveryMode::class)],
            'expedition_id' => [Rule::requiredIf($viaExpedition), 'nullable', Rule::exists('expeditions', 'id')->where('is_active', true)],
            'tracking_no' => [Rule::requiredIf($viaExpedition), 'nullable', 'string', 'max:50',
                Rule::unique('shipments')->where('expedition_id', $this->expedition_id)->ignore($current?->id)],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'item_type' => ['required', Rule::enum(ItemType::class)],
            'item_detail' => ['nullable', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
            'weight_kg' => ['required', 'numeric', 'min:0'],
            // Dimensi: boleh kosong semua, tetapi bila salah satu diisi, ketiganya wajib.
            'length_cm' => ['nullable', 'required_with:width_cm,height_cm', 'numeric', 'min:0', 'max:99999'],
            'width_cm' => ['nullable', 'required_with:length_cm,height_cm', 'numeric', 'min:0', 'max:99999'],
            'height_cm' => ['nullable', 'required_with:length_cm,width_cm', 'numeric', 'min:0', 'max:99999'],
            'note' => ['nullable', 'string'],
            'status' => ['required', 'in:draft,sent'],
        ];
    }

    public function attributes(): array
    {
        return ['length_cm' => 'Panjang', 'width_cm' => 'Lebar', 'height_cm' => 'Tinggi'];
    }

    public function messages(): array
    {
        return ['tracking_no.unique' => 'No. Resi sudah dipakai untuk ekspedisi ini.'];
    }
}
