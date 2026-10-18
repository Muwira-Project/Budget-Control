<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_withheld_amount' => ['nullable', 'numeric', 'min:0'],
            'adjustments' => ['nullable', 'array', 'max:20'],
            'adjustments.*.jenis' => ['required', 'in:discount,tax,other'],
            'adjustments.*.nominal' => ['required', 'numeric', 'gt:0'],
            'adjustments.*.akun_id' => ['nullable', 'integer', 'exists:akuns,id'],
            'adjustments.*.keterangan' => ['nullable', 'string', 'max:1000'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
