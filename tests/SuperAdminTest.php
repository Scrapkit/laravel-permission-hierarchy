<?php

use Illuminate\Support\Facades\Gate;
use Scrapkit\PermissionHierarchy\Models\Role;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\User;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\UserWithoutHierarchy;

it('recognises a super admin by role name, not by rank', function () {
    expect(createSuperAdmin()->isSuperAdmin())->toBeTrue()
        ->and(createUserWithRanks(0)->isSuperAdmin())->toBeFalse()
        ->and(createUser()->isSuperAdmin())->toBeFalse();
});

it('grants a super admin every ability', function () {
    Gate::define('reports.export', fn () => false);

    expect(createSuperAdmin()->can('reports.export'))->toBeTrue()
        ->and(createSuperAdmin()->can('undefined.ability'))->toBeTrue()
        ->and(createUserWithRanks(0)->can('reports.export'))->toBeFalse();
});

it('grants a super admin abilities against ordinary users and roles', function () {
    Gate::define('touch', fn () => false);

    expect(createSuperAdmin()->can('touch', createUserWithRanks(1)))->toBeTrue()
        ->and(createSuperAdmin()->can('touch', createRole(1)))->toBeTrue();
});

it('leaves the decision to the ability when the target is a super admin', function () {
    Gate::define('manage-it', fn (User $user, $target) => $user->canManage($target));
    Gate::define('see-it', fn () => true);

    $actor = createSuperAdmin();

    foreach ([createSuperAdmin(), $actor, superAdminRole()] as $target) {
        expect($actor->can('manage-it', $target))->toBeFalse()
            ->and($actor->can('users.manage', $target))->toBeFalse()
            ->and($actor->can('see-it', $target))->toBeTrue();
    }
});

it('finds a super admin target in any argument position', function () {
    Gate::define('reassign', fn () => false);

    expect(createSuperAdmin()->can('reassign', [createRole(5), createSuperAdmin()]))->toBeFalse();
});

it('lets nobody manage a super admin, whatever their rank', function () {
    $aboveTheTop = createUserWithRanks(-1);

    expect($aboveTheTop->canManage(createSuperAdmin()))->toBeFalse()
        ->and($aboveTheTop->canManage(superAdminRole()))->toBeFalse()
        ->and(createSuperAdmin()->canManage(createSuperAdmin()))->toBeFalse();
});

it('lets a super admin manage everyone else, whatever their rank', function () {
    expect(createSuperAdmin()->canManage(createUserWithRanks(0)))->toBeTrue()
        ->and(createSuperAdmin()->canManage(createRole(-1)))->toBeTrue()
        ->and(createSuperAdmin()->canManage(createUser()))->toBeTrue();
});

it('protects a super admin held by a user model without the hierarchy trait', function () {
    superAdminRole();
    $target = UserWithoutHierarchy::create([
        'name' => 'Test User',
        'email' => uniqid().'@example.com',
        'password' => 'password',
    ]);
    $target->assignRole('superAdmin');

    expect(createUserWithRanks(0)->canManage($target))->toBeFalse();
});

it('filters super admins out of user and role queries', function () {
    $superAdmin = createSuperAdmin();
    $user = createUserWithRanks(3);
    $withoutRoles = createUser();

    expect(User::withoutSuperAdmin()->pluck('id')->all())->toEqualCanonicalizing([$user->id, $withoutRoles->id])
        ->and(Role::withoutSuperAdmin()->pluck('name')->all())->toBe([$user->roles->first()->name])
        ->and(User::count())->toBe(3);
});
