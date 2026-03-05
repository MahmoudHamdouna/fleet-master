<?php

namespace App\Http\Requests;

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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'client_id'      => 'required|exists:clients,id',
            'amount'         => 'required|numeric|min:1',
            'method'         => 'required|in:cash,check,bank_transfer',
            'payment_date'   => 'required|date',
            'reference_number' => 'nullable|string|max:50',
            'notes'          => 'nullable|string|max:500',
        ];
    }

    public function attributes()
    {
        return [
            'client_id' => 'العميل',
            'amount'    => 'المبلغ',
            'method'    => 'طريقة الدفع',
        ];
    }
}
