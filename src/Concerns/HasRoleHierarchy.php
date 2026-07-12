<?php

namespace Scrapkit\PermissionHierarchy\Concerns;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Contracts\Role;

/**
 * Compares users through the hierarchy rank of their roles.
 *
 * Meant for models using \Spatie\Permission\Traits\HasRoles.
 *
 * @property-read Collection<int, Role&Model> $roles
 *
 * @phpstan-require-extends Model
 */
trait HasRoleHierarchy
{
    /**
     * The user's effective rank: the best (lowest) hierarchy rank among
     * their roles, or null when the user has no roles. Rank 0 is the top
     * of the hierarchy; greater values sit further down.
     */
    public function hierarchyRank(): ?int
    {
        if ($this->roles->isEmpty()) {
            return null;
        }

        return (int) $this->roles->min(config('permission-hierarchy.column', 'hierarchy_rank'));
    }

    /**
     * Whether this user's effective rank is strictly better (lower number)
     * than the given user's. A user without roles outranks no one; a target
     * without roles (or without this trait) is outranked by any user
     * holding a role.
     */
    public function outranks(Model $user): bool
    {
        $ownRank = $this->hierarchyRank();

        if ($ownRank === null) {
            return false;
        }

        $userRank = method_exists($user, 'hierarchyRank') ? $user->hierarchyRank() : null;

        return $userRank === null || $ownRank < $userRank;
    }

    /**
     * Whether this user may manage the given user: only users with a
     * strictly worse (greater) effective rank can be managed.
     */
    public function canManage(Model $user): bool
    {
        return $this->outranks($user);
    }
}
