<?php

namespace App\Features\Trips\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @property-read string $code
 */
class VerifyTripOtpRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'size:6'],
        ];
    }
}
