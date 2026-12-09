<?php

namespace App\Features\Fleet\Presentation\Http\Requests;

use App\Features\Fleet\Domain\Enums\VehicleStatus;
use App\Features\Fleet\Domain\Enums\VehicleType;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreVehicleRequest extends FormRequest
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
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
                $this->driverRoleRule(),
            ],
            'type' => ['required', new Enum(VehicleType::class)],
            'model' => ['required', 'string', 'max:255'],
            'plate_number' => ['required', 'string', 'max:50', Rule::unique('vehicles', 'plate_number')],
            'status' => ['sometimes', new Enum(VehicleStatus::class)],
            'max_load_kg' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * A vehicle can only be registered to a user holding the driver role.
     */
    private function driverRoleRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            $user = User::query()->find($value);

            if ($user !== null && $user->role !== UserRole::Driver) {
                $fail('The selected user is not a driver.');
            }
        };
    }
}
