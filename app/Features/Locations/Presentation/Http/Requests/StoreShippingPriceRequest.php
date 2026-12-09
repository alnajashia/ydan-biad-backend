<?php

namespace App\Features\Locations\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShippingPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source_city_id' => [
                'required',
                'integer',
                Rule::exists('cities', 'id'),
                Rule::unique('shipping_prices', 'source_city_id')
                    ->where('destination_city_id', $this->input('destination_city_id')),
            ],
            'destination_city_id' => ['required', 'integer', Rule::exists('cities', 'id')],
            'price' => ['required', 'numeric', 'min:0'],
            'price_per_kg' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
