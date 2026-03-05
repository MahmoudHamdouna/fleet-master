<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleRequest extends FormRequest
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
        // 1. المنطق: هل إحنا في حالة تعديل؟ 
        // إذا كان المسار يحتوي على 'vehicle' (اسم الـ Parameter في الـ Route)
        $vehicleId = $this->route('vehicle') ? $this->route('vehicle')->id : null;

        return [
            'plate_number' => [
                'required',
                'string',
                // 2. اللوجيك الذكي:
                // إذا في ID (تعديل) بيعمل ignore، إذا ما في (إضافة) بيطبق الـ unique عادي
                Rule::unique('tenant.vehicles', 'plate_number')->ignore($vehicleId),
            ],
            'model' => 'required|string',
            'year'  => 'required|numeric',
            'max_payload_weight' => 'required|numeric|min:0',
            'fuel_type' => 'required|in:diesel,gasoline,electric',
            'license_expiry' => 'nullable|date',
            'license_image_path' => [
                'nullable',
                $vehicleId ? 'sometimes' : 'required_without:license_image_path', // لو إضافة ممكن نطلبه إجباري
                'image',
                'mimes:jpg,png,pdf',
                'max:2048'
            ],
            'driver_id' => 'nullable|exists:tenant.drivers,id',
        ];
    }
}
