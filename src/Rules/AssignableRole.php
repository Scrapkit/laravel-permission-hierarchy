<?php

namespace Scrapkit\PermissionHierarchy\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * The value names a role the acting user can manage, and so assign.
 *
 * Only the rank counts: the role may hold permissions the user lacks.
 */
final class AssignableRole implements ValidationRule
{
    public function __construct(private readonly ?Model $user) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->isAssignable($value)) {
            $fail('You cannot assign this role.')->translate();
        }
    }

    /**
     * A name can exist once per guard: every match must be manageable.
     */
    private function isAssignable(string $name): bool
    {
        $role = config('permission.models.role');

        $matches = $role::query()->where('name', $name)->count();

        return $matches > 0
            && $matches === $role::query()->manageableBy($this->user)->where('name', $name)->count();
    }
}
