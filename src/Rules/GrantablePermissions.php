<?php

namespace Scrapkit\PermissionHierarchy\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Scrapkit\PermissionHierarchy\Support\SuperAdmin;

/**
 * The value is the full list of permission names a role should end up with,
 * and every difference from its current list is a permission the acting user
 * holds. Permissions the user lacks can be neither added nor removed.
 *
 * Omit the role when validating a new one.
 */
final class GrantablePermissions implements ValidationRule
{
    public function __construct(
        private readonly ?Model $user,
        private readonly ?Model $role = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value) || ! $this->areGrantable($value)) {
            $fail('You can only grant or revoke permissions you hold.')->translate();
        }
    }

    /**
     * @param  array<array-key, mixed>  $submitted
     */
    private function areGrantable(array $submitted): bool
    {
        if (array_filter($submitted, 'is_string') !== $submitted) {
            return false;
        }

        if (SuperAdmin::is($this->user)) {
            return true;
        }

        $current = $this->role?->getAttribute('permissions')->pluck('name')->all() ?? [];
        $held = $this->user !== null && method_exists($this->user, 'getAllPermissions')
            ? $this->user->getAllPermissions()->pluck('name')->all()
            : [];

        $changed = [...array_diff($submitted, $current), ...array_diff($current, $submitted)];

        return array_diff($changed, $held) === [];
    }
}
