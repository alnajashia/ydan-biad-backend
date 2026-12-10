<?php

namespace App\Features\Customers\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Home delivery request payload — one of two shapes:
 *
 *  - «بعنوان مسجل»: address_id of one of the customer's saved addresses.
 *  - «ليس لدي عنوان»: city_id + district_id + address_details (+ optional
 *    coordinates) describing a new address.
 *
 * When address_id is present it wins and the free-form fields are not
 * required; ownership of the saved address is enforced in the use case.
 */
class RequestHomeDeliveryRequest extends FormRequest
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
            'address_id' => ['nullable', 'integer', Rule::exists('customer_addresses', 'id')],
            'city_id' => ['required_without:address_id', 'integer', Rule::exists('cities', 'id')],
            'district_id' => [
                'required_without:address_id',
                'integer',
                Rule::exists('districts', 'id')->where(
                    fn ($query) => $query->where('city_id', $this->input('city_id')),
                ),
            ],
            'address_details' => ['required_without:address_id', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
