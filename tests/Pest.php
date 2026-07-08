<?php

use Scrapkit\PermissionHierarchy\Models\Role;
use Scrapkit\PermissionHierarchy\Tests\TestCase;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\BaseControllerTestCase;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\CustomGateNameTestCase;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\CustomRoleTestCase;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\DisabledGateTestCase;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\User;

uses(TestCase::class)->in(
    'ArchTest.php',
    'HasRoleHierarchyTest.php',
    'GateTest.php',
    'RoleModelTest.php',
    'MigrationTest.php',
);
uses(CustomGateNameTestCase::class)->in('GateConfigTest.php');
uses(BaseControllerTestCase::class)->in('BaseControllerTest.php', 'BaseControllerResolutionTest.php');
uses(DisabledGateTestCase::class)->in('DisabledGateTest.php');
uses(CustomRoleTestCase::class)->in('CustomRoleTest.php');

function createUser(array $attributes = []): User
{
    return User::create(array_merge([
        'name' => 'Test User',
        'email' => uniqid().'@example.com',
        'password' => 'password',
    ], $attributes));
}

function createRole(int $rank, ?string $name = null): Role
{
    return Role::create([
        'name' => $name ?? 'role-'.uniqid(),
        'hierarchy_rank' => $rank,
    ]);
}

function createUserWithRanks(int ...$ranks): User
{
    $user = createUser();

    foreach ($ranks as $rank) {
        $user->assignRole(createRole($rank));
    }

    return $user->load('roles');
}
