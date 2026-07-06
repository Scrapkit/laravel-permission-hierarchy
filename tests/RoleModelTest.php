<?php

use Scrapkit\PermissionHierarchy\Models\Role;

it('accepts the hierarchy rank via mass assignment and casts it to an integer', function () {
    $role = Role::create(['name' => 'admin', 'hierarchy_rank' => '5']);

    expect($role->hierarchy_rank)->toBeInt()->toBe(5)
        ->and($role->fresh()->hierarchy_rank)->toBeInt()->toBe(5);
});

it('defaults the hierarchy rank to zero', function () {
    $role = Role::create(['name' => 'member']);

    expect($role->fresh()->hierarchy_rank)->toBe(0);
});

it('allows negative hierarchy ranks', function () {
    $role = Role::create(['name' => 'guest', 'hierarchy_rank' => -1]);

    expect($role->fresh()->hierarchy_rank)->toBe(-1);
});
