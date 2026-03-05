<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTripRequest extends FormRequest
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
            'client_id'      => 'nullable|exists:clients,id',
            'vehicle_id'     => 'required|exists:vehicles,id',
            'driver_id'      => 'required|exists:drivers,id',
            'origin'         => 'required|string|max:255',
            'destination'    => 'required|string|max:255',
            'departure_time' => 'required|date',
            'total_revenue'  => 'nullable|numeric|min:0',
            'total_expenses' => 'nullable|numeric|min:0',
            'expenses'       => 'nullable|array',
            'notes'          => 'nullable|string',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // فحص الائتمان فقط إذا كان هناك عميل (لأن الحقل عندك nullable)
            if ($this->client_id) {
                $client = \App\Models\Client::find($this->client_id);
                if ($client && ($client->balance + ($this->total_revenue ?? 0)) > $client->credit_limit) {
                    $validator->errors()->add('client_id', 'هذا العميل تجاوز سقف الائتمان المسموح به.');
                }
            }
        });
    }
}
