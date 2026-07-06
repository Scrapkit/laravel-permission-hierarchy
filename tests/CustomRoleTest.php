<?php

use Scrapkit\PermissionHierarchy\Tests\TestSupport\CustomRole;

it('supports a consumer role model using the HasHierarchyRank trait', function () {
    $role = CustomRole::create(['name' => 'editor', 'hierarchy_rank' => '7']);

    expect($role->hierarchy_rank)->toBeInt()->toBe(7);
});

it('applies the hierarchy rule end-to-end with a custom role model', function () {
    $manager = createUser();
    $manager->assignRole(CustomRole::create(['name' => 'manager', 'hierarchy_rank' => 10]));

    $employee = createUser();
    $employee->assignRole(CustomRole::create(['name' => 'employee', 'hierarchy_rank' => 5]));

    expect($manager->load('roles')->hierarchyRank())->toBe(10)
        ->and($manager->canManage($employee))->toBeTrue()
        ->and($employee->canManage($manager))->toBeFalse();
});
