<?php

namespace Scrapkit\PermissionHierarchy\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Scrapkit\PermissionHierarchy\Support\SuperAdmin;

/**
 * The value is not the super admin role name. Holding that name is what makes
 * a role super admin, so a role form must never be able to set it.
 *
 * Case is ignored because some databases compare names that way.
 */
final class UnreservedRoleName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $reserved = SuperAdmin::roleName();

        if ($reserved !== null && is_string($value) && Str::lower(trim($value)) === Str::lower($reserved)) {
            $fail('This role name is reserved.')->translate();
        }
    }
}
