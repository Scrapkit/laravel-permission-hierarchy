<?php

use Scrapkit\PermissionHierarchy\Models\Role;
use Scrapkit\PermissionHierarchy\Tests\TestCase;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\CustomGateNameTestCase;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\CustomRoleTestCase;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\CustomSuperAdminTestCase;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\DisabledGateTestCase;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\User;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\WithoutSuperAdminTestCase;

uses(TestCase::class)->in(
    'ArchTest.php',
    'HasRoleHierarchyTest.php',
    'GateTest.php',
    'RoleModelTest.php',
    'MigrationTest.php',
    'SuperAdminTest.php',
    'ManageRolesTest.php',
    'RulesTest.php',
);
uses(CustomGateNameTestCase::class)->in('GateConfigTest.php');
uses(DisabledGateTestCase::class)->in('DisabledGateTest.php');
uses(CustomRoleTestCase::class)->in('CustomRoleTest.php');
uses(CustomSuperAdminTestCase::class)->in('CustomSuperAdminTest.php');
uses(WithoutSuperAdminTestCase::class)->in('WithoutSuperAdminTest.php');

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

function superAdminRole(): Role
{
    return Role::firstOrCreate(['name' => 'superAdmin', 'guard_name' => 'web'], ['hierarchy_rank' => 0]);
}

function createSuperAdmin(): User
{
    return createUser()->assignRole(superAdminRole())->load('roles');
}
