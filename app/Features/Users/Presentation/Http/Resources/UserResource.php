<?php

namespace App\Features\Users\Presentation\Http\Resources;

use App\Features\Customers\Presentation\Http\Resources\CustomerResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->fullName,
            'phone' => $this->phone->value,
            'gender' => $this->gender->value,
            'status' => $this->status->value,
            'identity_type' => $this->identityType->value,
            'identity_number' => $this->identityNumber,
            'identity_front_image' => $this->existingImage($this->identityFrontImage),
            'identity_back_image' => $this->existingImage($this->identityBackImage),
            'identity_expiry_date' => $this->identityExpiryDate->format('Y-m-d'),
            'account_verified_at' => $this->accountVerifiedAt?->format(DATE_ATOM),
            'role' => $this->role->value,
            'customer' => $this->customer !== null ? new CustomerResource($this->customer) : null,
            'created_at' => $this->createdAt?->format(DATE_ATOM),
            'updated_at' => $this->updatedAt?->format(DATE_ATOM),
        ];
    }

    /**
     * Seeded placeholder paths (identity/front.jpg) point at files
     * that were never uploaded; return null for those so clients
     * show "no image" instead of a broken picture. Local uploads
     * keep returning their storage path (clients prefix /storage);
     * cloud uploads (Supabase Storage via the s3 disk) return a
     * short-lived signed URL: identity photos are sensitive, so the
     * bucket stays PRIVATE and no permanent public link ever exists.
     */
    private function existingImage(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $diskName = config('filesystems.uploads_disk', 'public');
        $disk = Storage::disk($diskName);

        if (! $disk->exists($path)) {
            return null;
        }

        if ($diskName === 'public') {
            return $path;
        }

        try {
            return $disk->temporaryUrl($path, now()->addMinutes(15));
        } catch (\Throwable) {
            return $disk->url($path);
        }
    }
}
