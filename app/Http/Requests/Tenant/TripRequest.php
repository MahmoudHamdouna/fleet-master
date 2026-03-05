<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class TripRequest extends FormRequest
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
            'client_id'      => 'required|exists:tenant.clients,id',
            'vehicle_id'     => 'required|exists:tenant.vehicles,id',
            'driver_id'      => 'required|exists:tenant.drivers,id',
            'origin'         => 'required|string|max:255',
            'destination'    => 'required|string|max:255',
            'departure_time' => 'required|date|after_or_equal:today',
            'total_revenue'  => 'required|numeric|min:0',
            'total_expenses' => 'nullable|numeric|min:0',
            'expenses' => 'nullable|array', // يجب أن يكون array وليس string
'expenses.*.label' => 'required|string',
'expenses.*.amount' => 'required|numeric',
            'notes'          => 'nullable|string',
            // في حالة التحديث فقط
            'status'         => 'sometimes|in:pending,in_progress,completed,cancelled',
        ];
    }
}
