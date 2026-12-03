<?php

namespace App\Features\Customers\Presentation\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * In-branch shipment creation: exactly the customer wizard payload,
 * plus the existing customer the employee is serving at the counter.
 */
class StoreEmployeeShipmentRequest extends StoreCustomerShipmentRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
        ]);
    }
}
