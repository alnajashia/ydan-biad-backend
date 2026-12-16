<?php

namespace App\Features\Permissions\Presentation\Http\Controllers;

use App\Features\Permissions\Application\Services\PermissionService;
use App\Features\Permissions\Domain\PermissionCatalog;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    public function __construct(private PermissionService $permissions) {}

    /**
     * Catalog + role defaults, for the admin permissions UI.
     */
    public function index(): JsonResponse
    {
        $catalog = [];
        foreach (PermissionCatalog::all() as $code => $meta) {
            $catalog[] = [
                'code' => $code,
                'label_ar' => $meta['label'],
                'group' => $meta['group'],
            ];
        }

        return response()->json([
            'permissions' => $catalog,
            'role_defaults' => PermissionCatalog::roleDefaults(),
        ]);
    }

    public function showForUser(User $user): JsonResponse
    {
        return response()->json([
            'user_id' => $user->id,
            'role' => $user->role?->value,
            'effective' => $this->permissions->effectiveFor($user),
            'overrides' => $this->permissions->overridesFor($user),
        ]);
    }

    /**
     * Body: {overrides: {code: true|false|null}} — null clears the
     * override back to the role default.
     */
    public function updateForUser(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'overrides' => ['required', 'array'],
            'overrides.*' => ['nullable', 'boolean'],
        ]);

        $this->permissions->setOverrides($user, $validated['overrides']);

        return $this->showForUser($user);
    }

    /**
     * The caller's own effective permissions, so frontends can hide
     * UI the user cannot use.
     */
    public function mine(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'role' => $user->role?->value,
            'permissions' => $this->permissions->effectiveFor($user),
        ]);
    }
}
