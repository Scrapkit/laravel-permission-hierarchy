<?php

namespace Scrapkit\PermissionHierarchy\Models;

use Scrapkit\PermissionHierarchy\Models\Concerns\HasHierarchyRank;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property int $hierarchy_rank
 */
class Role extends SpatieRole
{
    use HasHierarchyRank;
}
