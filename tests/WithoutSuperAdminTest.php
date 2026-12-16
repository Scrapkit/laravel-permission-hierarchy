<?php

use Illuminate\Support\Facades\Validator;
use Scrapkit\PermissionHierarchy\Models\Role;
use Scrapkit\PermissionHierarchy\Rules\UnreservedRoleName;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\User;

it('treats the role as an ordinary one when the feature is disabled', function () {
    $user = createUser()->assignRole(createRole(1, 'superAdmin'));

    expect($user->isSuperAdmin())->toBeFalse()
        ->and($user->can('anything'))->toBeFalse()
        ->and(createUserWithRanks(0)->canManage($user))->toBeTrue()
        ->and(User::withoutSuperAdmin()->count())->toBe(User::count())
        ->and(Role::withoutSuperAdmin()->count())->toBe(Role::count())
        ->and(Validator::make(['name' => 'superAdmin'], ['name' => new UnreservedRoleName])->passes())->toBeTrue();
});
