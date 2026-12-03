<?php

namespace App\Features\Locations\Presentation\Http\Requests;

use App\Features\Customers\Infrastructure\Persistence\Models\ShippingPrice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateShippingPriceRequest extends FormRequest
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
            'source_city_id' => ['sometimes', 'integer', Rule::exists('cities', 'id')],
            'destination_city_id' => ['sometimes', 'integer', Rule::exists('cities', 'id')],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'price_per_kg' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * The (source, destination) pair must stay unique across all price rows,
     * whichever of the two fields the update actually changes.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $priceId = (int) $this->route('price');
            $current = ShippingPrice::query()->find($priceId);

            if ($current === null) {
                return;
            }

            $sourceCityId = (int) $this->input('source_city_id', $current->source_city_id);
            $destinationCityId = (int) $this->input('destination_city_id', $current->destination_city_id);

            $conflicts = ShippingPrice::query()
                ->where('source_city_id', $sourceCityId)
                ->where('destination_city_id', $destinationCityId)
                ->where('id', '!=', $priceId)
                ->exists();

            if ($conflicts) {
                $validator->errors()->add(
                    'source_city_id',
                    'The source and destination city pair already has a shipping price.',
                );
            }
        });
    }
}
