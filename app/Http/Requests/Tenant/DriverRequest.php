<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class DriverRequest extends FormRequest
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

        $driverId = $this->driver?->id; // لجلب ID السائق في حالة الـ Update

        return [
            'name'            => 'required|string|max:255',
            'phone'           => "required|string|unique:drivers,phone,{$driverId}",
            'email'           => "nullable|email|unique:drivers,email,{$driverId}",
            'identity_number' => "required|string|unique:drivers,identity_number,{$driverId}",
            'license_number'  => 'required|string',
            'license_expiry'  => 'required|date',
            'nationality'     => 'nullable|string|max:100',
            'joined_at'       => 'nullable|date',
            'photo_path'           => 'nullable|image|max:2048',
            'license_image_path'   => 'nullable|image|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'يجب إدخال اسم السائق.',
            'phone.unique' => 'رقم الهاتف هذا مسجل مسبقاً.',
            'identity_number.required' => 'رقم الهوية مطلوب للتدقيق الأمني.',
            'photo.image' => 'الملف المرفق يجب أن يكون صورة.',
        ];
    }
}
