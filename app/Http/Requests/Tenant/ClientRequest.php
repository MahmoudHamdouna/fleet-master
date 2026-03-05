<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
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
        // سينيور تريك: الحصول على ID العميل من الرابط في حالة التحديث
        $clientId = $this->route('client') ? $this->route('client')->id : null;

        return [
            'name'           => 'required|string|max:255|min:3',
            'contact_person' => 'nullable|string|max:255',
            'phone'          => 'required|string|max:20', 
            'email'          => [
                'nullable',
                'email',
                'max:255',
                // سينيور تريك: التحقق من فريد الإيميل مع استثناء العميل الحالي عند التحديث
                Rule::unique('clients', 'email')->ignore($clientId),
            ],
            'address'        => 'nullable|string|max:500',
            'tax_number'     => 'nullable|string|max:50',
            'credit_limit'   => 'nullable|numeric|min:0',
            'notes'          => 'nullable|string',
            'is_active'      => 'boolean'
        ];
    }

    /**
     * تخصيص أسماء الحقول لتظهر بشكل لائق في رسائل الخطأ
     */
    public function attributes(): array
    {
        return [
            'name' => 'اسم العميل',
            'phone' => 'رقم الهاتف',
            'email' => 'البريد الإلكتروني',
            'credit_limit' => 'سقف الائتمان',
        ];
    }
}
