<?php

namespace Scrapkit\PermissionHierarchy\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Scrapkit\PermissionHierarchy\Support\SuperAdmin;
use Spatie\Permission\Contracts\Role;

/**
 * Compares users and roles through their hierarchy rank.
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
     * Whether this user holds the configured super admin role.
     */
    public function isSuperAdmin(): bool
    {
        return SuperAdmin::is($this);
    }

    /**
     * Whether this user's effective rank is strictly better (lower number)
     * than the given user's or role's. A user without roles outranks no one;
     * a target user without roles (or without this trait) is outranked by any
     * user holding a role.
     */
    public function outranks(Model $target): bool
    {
        $ownRank = $this->hierarchyRank();

        if ($ownRank === null) {
            return false;
        }

        if ($target instanceof Role) {
            return $ownRank < (int) $target->getAttribute(config('permission-hierarchy.column', 'hierarchy_rank'));
        }

        $targetRank = method_exists($target, 'hierarchyRank') ? $target->hierarchyRank() : null;

        return $targetRank === null || $ownRank < $targetRank;
    }

    /**
     * Whether this user may manage the given user or role: only targets with
     * a strictly worse (greater) rank can be managed. Nobody manages a super
     * admin, and a super admin manages everyone else, whatever the ranks.
     */
    public function canManage(Model $target): bool
    {
        if (SuperAdmin::is($target)) {
            return false;
        }

        return $this->isSuperAdmin() || $this->outranks($target);
    }

    /**
     * Exclude the users holding the super admin role.
     *
     * @param  Builder<covariant Model>  $query
     */
    public function scopeWithoutSuperAdmin(Builder $query): void
    {
        $name = SuperAdmin::roleName();

        if ($name !== null) {
            $query->whereDoesntHave('roles', fn (Builder $roles) => $roles->where('name', $name));
        }
    }
}
