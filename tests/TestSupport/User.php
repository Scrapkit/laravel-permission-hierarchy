<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Scrapkit\PermissionHierarchy\Concerns\HasRoleHierarchy;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoleHierarchy;
    use HasRoles;

    protected $table = 'users';

    protected $guarded = [];

    protected string $guard_name = 'web';
}
