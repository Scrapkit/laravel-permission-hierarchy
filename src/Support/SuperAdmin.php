<?php

namespace Scrapkit\PermissionHierarchy\Support;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Contracts\Role;

/**
 * The only place that knows what makes a role, or a user, a super admin.
 *
 * @internal
 */
final class SuperAdmin
{
    /**
     * The configured role name, or null when the feature is disabled.
     */
    public static function roleName(): ?string
    {
        $name = config('permission-hierarchy.super_admin_role', 'superAdmin');

        return is_string($name) && $name !== '' ? $name : null;
    }

    /**
     * Whether the given model is the super admin role or a user holding it.
     */
    public static function is(mixed $target): bool
    {
        $name = self::roleName();

        if ($name === null || ! $target instanceof Model) {
            return false;
        }

        if ($target instanceof Role) {
            return $target->getAttribute('name') === $name;
        }

        return method_exists($target, 'roles')
            && $target->getAttribute('roles')->contains('name', $name);
    }

    /**
     * Gate::before callback: a super admin holds every ability, except against
     * another super admin. There the bypass steps aside and the ability's own
     * policy decides, so a rank check is enough to protect them.
     *
     * @param  array<array-key, mixed>  $arguments
     */
    public static function bypass(mixed $user, string $ability, array $arguments = []): ?bool
    {
        if (! self::is($user)) {
            return null;
        }

        foreach ($arguments as $argument) {
            if (self::is($argument)) {
                return null;
            }
        }

        return true;
    }
}
