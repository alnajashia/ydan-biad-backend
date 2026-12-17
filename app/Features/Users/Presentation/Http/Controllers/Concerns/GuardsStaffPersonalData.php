<?php

namespace App\Features\Users\Presentation\Http\Controllers\Concerns;

use App\Features\Users\Domain\Enums\UserRole;
use Illuminate\Http\Request;

/**
 * Ahmed's rule (2026-12-17): staff (branch manager, employee, warehouse
 * keeper, courier, driver) may never edit personal data — not even
 * their own. Only the system admin edits personal data, and staff may
 * change only their password (POST /me/password).
 */
trait GuardsStaffPersonalData
{
    protected function guardStaffPersonalEdit(Request $request, int $targetUserId): void
    {
        $actor = $request->user();
        if ($actor === null || $actor->role === UserRole::Admin || $actor->role === UserRole::Customer) {
            return;
        }
        if ($actor->id === $targetUserId) {
            abort(403, 'لا يمكنك تعديل بياناتك الشخصية. تواصل مع مدير النظام، ويمكنك تغيير كلمة المرور فقط.');
        }
    }
}
