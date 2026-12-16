<?php

use Illuminate\Support\Facades\Validator;
use Scrapkit\PermissionHierarchy\Models\Role;
use Scrapkit\PermissionHierarchy\Rules\AssignableRole;
use Scrapkit\PermissionHierarchy\Rules\GrantablePermissions;
use Scrapkit\PermissionHierarchy\Rules\UnreservedRoleName;
use Spatie\Permission\Models\Permission;

function passes(mixed $value, object $rule): bool
{
    return Validator::make(['field' => $value], ['field' => [$rule]])->passes();
}

beforeEach(function () {
    foreach (['post:create', 'post:delete', 'user:suspend'] as $name) {
        Permission::create(['name' => $name]);
    }
});

it('accepts only roles the user can manage', function () {
    superAdminRole();
    createRole(1, 'above');
    createRole(5, 'peer');
    createRole(9, 'below');
    $user = createUser()->assignRole('peer');

    expect(passes('below', new AssignableRole($user)))->toBeTrue()
        ->and(passes('peer', new AssignableRole($user)))->toBeFalse()
        ->and(passes('above', new AssignableRole($user)))->toBeFalse()
        ->and(passes('missing', new AssignableRole($user)))->toBeFalse()
        ->and(passes(['below'], new AssignableRole($user)))->toBeFalse()
        ->and(passes('below', new AssignableRole(createUser())))->toBeFalse()
        ->and(passes('below', new AssignableRole(null)))->toBeFalse();
});

it('never accepts the super admin role, even from a super admin', function () {
    $superAdmin = createSuperAdmin();
    createRole(0, 'admin');

    expect(passes('superAdmin', new AssignableRole($superAdmin)))->toBeFalse()
        ->and(passes('admin', new AssignableRole($superAdmin)))->toBeTrue();
});

it('refuses a role name that is out of reach in another guard', function () {
    createRole(1, 'editor');
    Role::create(['name' => 'editor', 'guard_name' => 'api', 'hierarchy_rank' => 9]);

    expect(passes('editor', new AssignableRole(createUserWithRanks(5))))->toBeFalse();
});

it('accepts an assignable role holding permissions the user lacks', function () {
    $role = createRole(9, 'below');
    $role->givePermissionTo('user:suspend');

    expect(passes('below', new AssignableRole(createUserWithRanks(5))))->toBeTrue();
});

it('grants only permissions the user holds, directly or through a role', function () {
    $user = createUserWithRanks(5);
    $user->roles->first()->givePermissionTo('post:create');
    $user->givePermissionTo('post:delete');

    expect(passes(['post:create', 'post:delete'], new GrantablePermissions($user)))->toBeTrue()
        ->and(passes([], new GrantablePermissions($user)))->toBeTrue()
        ->and(passes(['post:create', 'user:suspend'], new GrantablePermissions($user)))->toBeFalse()
        ->and(passes(['post:create'], new GrantablePermissions(null)))->toBeFalse();
});

it('keeps the permissions the user lacks untouched on an existing role', function () {
    $user = createUserWithRanks(5);
    $user->givePermissionTo('post:create', 'post:delete');

    $role = createRole(9);
    $role->givePermissionTo('user:suspend', 'post:delete');

    $rule = fn () => new GrantablePermissions($user, $role);

    expect(passes(['user:suspend', 'post:create'], $rule()))->toBeTrue()
        ->and(passes(['user:suspend'], $rule()))->toBeTrue()
        ->and(passes(['post:delete'], $rule()))->toBeFalse()
        ->and(passes([], $rule()))->toBeFalse();
});

it('lets a super admin grant and revoke anything', function () {
    $role = createRole(9);
    $role->givePermissionTo('user:suspend');

    expect(passes(['post:create'], new GrantablePermissions(createSuperAdmin(), $role)))->toBeTrue();
});

it('refuses permission values that are not a list of names', function () {
    $user = createUser();
    $user->givePermissionTo('post:create');

    expect(passes('user:suspend', new GrantablePermissions($user)))->toBeFalse()
        ->and(passes([1], new GrantablePermissions($user)))->toBeFalse()
        ->and(passes([['post:create']], new GrantablePermissions($user)))->toBeFalse();
});

it('reserves the super admin role name, ignoring case', function () {
    expect(passes('superAdmin', new UnreservedRoleName))->toBeFalse()
        ->and(passes('SUPERADMIN', new UnreservedRoleName))->toBeFalse()
        ->and(passes('editor', new UnreservedRoleName))->toBeTrue();
});
