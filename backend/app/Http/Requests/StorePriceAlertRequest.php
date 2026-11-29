<?php

namespace App\Http\Requests;

use App\Models\Gadget;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class StorePriceAlertRequest extends FormRequest
{
    private ?Gadget $gadgetRecord = null;

    public function authorize(): bool
    {
        return true;
    }

    public function resolvedGadget(): Gadget
    {
        return $this->gadgetRecord ??= $this->user()->gadgets()->findOrFail((int) $this->route('id'));
    }

    public function rules(): array
    {
        $gadget = $this->resolvedGadget();

        return [
            'threshold_price' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('price_alerts', 'threshold_price')->where('gadget_id', $gadget->id),
            ],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'threshold_price.unique' => 'Alert untuk nominal harga tersebut sudah ada pada gadget ini',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $gadget = $this->resolvedGadget();

                if ($gadget->status !== 'wishlist') {
                    $validator->errors()->add('gadget', 'Alert harga hanya dapat ditambahkan pada gadget berstatus wishlist');
                }

                if ($gadget->priceAlerts()->count() >= 3) {
                    $validator->errors()->add('gadget', 'Maksimal 3 alert harga untuk setiap gadget');
                }

                if (! $validator->errors()->has('threshold_price') && $this->integer('threshold_price') >= $gadget->current_price) {
                    $validator->errors()->add('threshold_price', 'Harga alert harus lebih rendah dari harga terkini gadget');
                }
            },
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        Log::warning('Validation failed for storing price alert', [
            'user' => (string) ($this->user()?->id ?? 'guest'),
            'action' => 'store_price_alert_validation',
            'reason' => $validator->errors()->toArray(),
        ]);

        parent::failedValidation($validator);
    }
}
