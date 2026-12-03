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

class UpdateVehicleRequest extends FormRequest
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
        $vehicleId = $this->route('vehicle');

        return [
            'user_id' => [
                'sometimes',
                'integer',
                Rule::exists('users', 'id'),
                $this->driverRoleRule(),
            ],
            'type' => ['sometimes', new Enum(VehicleType::class)],
            'model' => ['sometimes', 'string', 'max:255'],
            'plate_number' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('vehicles', 'plate_number')->ignore($vehicleId),
            ],
            'status' => ['sometimes', new Enum(VehicleStatus::class)],
            'max_load_kg' => ['sometimes', 'numeric', 'min:0'],
        ];
    }

    /**
     * Reassigning a vehicle is only allowed to a user holding the driver role.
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
