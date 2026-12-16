<?php

namespace Scrapkit\PermissionHierarchy\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Scrapkit\PermissionHierarchy\Support\SuperAdmin;

/**
 * Makes a role model rank-aware.
 *
 * @phpstan-require-extends Model
 */
trait HasHierarchyRank
{
    public function initializeHasHierarchyRank(): void
    {
        $this->mergeCasts([
            $this->hierarchyRankColumn() => 'integer',
        ]);
    }

    /**
     * Keep only the roles the given user can manage, and so assign to others:
     * the query counterpart of canManage().
     *
     * @param  Builder<covariant Model>  $query
     */
    public function scopeManageableBy(Builder $query, ?Model $user): void
    {
        $this->scopeWithoutSuperAdmin($query);

        if (SuperAdmin::is($user)) {
            return;
        }

        $rank = $user !== null && method_exists($user, 'hierarchyRank') ? $user->hierarchyRank() : null;

        if ($rank === null) {
            $query->whereKey([]);

            return;
        }

        $query->where($this->qualifyColumn($this->hierarchyRankColumn()), '>', $rank);
    }

    /**
     * Exclude the super admin role.
     *
     * @param  Builder<covariant Model>  $query
     */
    public function scopeWithoutSuperAdmin(Builder $query): void
    {
        $name = SuperAdmin::roleName();

        if ($name !== null) {
            $query->where($this->qualifyColumn('name'), '!=', $name);
        }
    }

    /**
     * Place a role created without a rank at the bottom of the hierarchy.
     *
     * Done here rather than in a "creating" listener because seeders often
     * mute model events, and the column default would then put it at the top.
     *
     * @param  Builder<static>  $query
     * @return bool
     */
    protected function performInsert(Builder $query)
    {
        $column = $this->hierarchyRankColumn();

        if ($this->getAttribute($column) === null) {
            $this->setAttribute($column, (int) $this->newQueryWithoutScopes()->max($column) + 1);
        }

        return parent::performInsert($query);
    }

    private function hierarchyRankColumn(): string
    {
        return config('permission-hierarchy.column', 'hierarchy_rank');
    }
}
