<?php

use Illuminate\Support\Facades\Gate;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\UserWithoutHierarchy;

it('registers the gate under the default ability name', function () {
    expect(Gate::has('users.manage'))->toBeTrue();
});

it('grants the ability against a worse ranked user', function () {
    expect(createUserWithRanks(5)->can('users.manage', createUserWithRanks(10)))->toBeTrue();
});

it('denies the ability against an equally ranked user', function () {
    expect(createUserWithRanks(5)->can('users.manage', createUserWithRanks(5)))->toBeFalse();
});

it('denies the ability against a better ranked user', function () {
    expect(createUserWithRanks(10)->can('users.manage', createUserWithRanks(5)))->toBeFalse();
});

it('denies without throwing when the acting user lacks the trait', function () {
    $user = UserWithoutHierarchy::create([
        'name' => 'Test User',
        'email' => uniqid().'@example.com',
        'password' => 'password',
    ]);

    expect($user->can('users.manage', createUser()))->toBeFalse();
});

it('is bypassed by a consumer Gate::before check', function () {
    Gate::before(fn () => true);

    expect(createUser()->can('users.manage', createUserWithRanks(10)))->toBeTrue();
});
