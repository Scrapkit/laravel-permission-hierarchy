<?php

use Scrapkit\PermissionHierarchy\Models\Role;

it('can manage only roles with a strictly worse rank', function () {
    $manager = createUserWithRanks(5);

    expect($manager->canManage(createRole(10)))->toBeTrue()
        ->and($manager->canManage(createRole(5)))->toBeFalse()
        ->and($manager->canManage($manager->roles->first()))->toBeFalse()
        ->and($manager->canManage(createRole(1)))->toBeFalse()
        ->and(createUser()->canManage(createRole(10)))->toBeFalse();
});

it('compares the rank of a role target when outranking', function () {
    expect(createUserWithRanks(5)->outranks(createRole(10)))->toBeTrue()
        ->and(createUserWithRanks(5)->outranks(createRole(1)))->toBeFalse();
});

it('lists the roles a user can manage', function () {
    superAdminRole();
    createRole(5, 'peer');
    createRole(6, 'below');
    createRole(1, 'above');

    $names = fn ($user) => Role::manageableBy($user)->orderBy('name')->pluck('name')->all();

    $manager = createUser()->assignRole('peer');

    expect($names($manager))->toBe(['below'])
        ->and($names(createSuperAdmin()))->toBe(['above', 'below', 'peer'])
        ->and($names(createUser()))->toBe([])
        ->and($names(null))->toBe([]);
});

it('agrees with canManage for every role', function () {
    superAdminRole();
    foreach ([-1, 0, 3, 9] as $rank) {
        createRole($rank);
    }

    foreach ([createUserWithRanks(-1), createUserWithRanks(3), createUser(), createSuperAdmin()] as $user) {
        $listed = Role::manageableBy($user)->pluck('id')->all();
        $allowed = Role::all()->filter(fn (Role $role) => $user->canManage($role))->pluck('id')->all();

        expect($listed)->toEqualCanonicalizing($allowed);
    }
});

it('places a role created without a rank at the bottom', function () {
    expect(Role::create(['name' => 'first'])->hierarchy_rank)->toBe(1);

    createRole(7);

    $role = Role::create(['name' => 'last']);

    expect($role->hierarchy_rank)->toBe(8)
        ->and($role->fresh()->hierarchy_rank)->toBe(8)
        ->and(Role::findOrCreate('later')->hierarchy_rank)->toBe(9);
});

it('places a role at the bottom even when model events are muted', function () {
    createRole(7);

    $role = Role::withoutEvents(fn () => Role::create(['name' => 'seeded']));

    expect($role->fresh()->hierarchy_rank)->toBe(8);
});

it('keeps an explicit rank, including zero', function () {
    createRole(7);

    expect(Role::create(['name' => 'top', 'hierarchy_rank' => 0])->fresh()->hierarchy_rank)->toBe(0);
});
