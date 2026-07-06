<?php

namespace Scrapkit\PermissionHierarchy\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Adds the hierarchy rank cast to a role model.
 *
 * @phpstan-require-extends Model
 */
trait HasHierarchyRank
{
    public function initializeHasHierarchyRank(): void
    {
        $this->mergeCasts([
            config('permission-hierarchy.column', 'hierarchy_rank') => 'integer',
        ]);
    }
}
