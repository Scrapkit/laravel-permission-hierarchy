<?php

use Illuminate\Support\Facades\DB;

it('has a null hierarchy rank when the user has no roles', function () {
    expect(createUser()->hierarchyRank())->toBeNull();
});

it('returns the rank of the single assigned role', function () {
    expect(createUserWithRanks(5)->hierarchyRank())->toBe(5);
});

it('returns the best rank when the user has multiple roles', function () {
    expect(createUserWithRanks(10, 1, 3)->hierarchyRank())->toBe(1);
});

it('outranks a user with a strictly worse rank', function () {
    expect(createUserWithRanks(5)->outranks(createUserWithRanks(10)))->toBeTrue();
});

it('does not outrank a user with the same rank', function () {
    expect(createUserWithRanks(5)->outranks(createUserWithRanks(5)))->toBeFalse();
});

it('does not outrank a user with a better rank', function () {
    expect(createUserWithRanks(10)->outranks(createUserWithRanks(5)))->toBeFalse();
});

it('never outranks anyone without roles, even a target without roles', function () {
    $withoutRoles = createUser();

    expect($withoutRoles->outranks(createUserWithRanks(1)))->toBeFalse()
        ->and($withoutRoles->outranks(createUser()))->toBeFalse();
});

it('outranks a user without roles even with the worst possible rank', function () {
    expect(createUserWithRanks(1000)->outranks(createUser()))->toBeTrue();
});

it('can manage only users with a strictly worse rank', function () {
    $manager = createUserWithRanks(5);

    expect($manager->canManage(createUserWithRanks(10)))->toBeTrue()
        ->and($manager->canManage(createUserWithRanks(5)))->toBeFalse()
        ->and($manager->canManage(createUserWithRanks(1)))->toBeFalse();
});

it('cannot manage itself', function () {
    $user = createUserWithRanks(5);

    expect($user->canManage($user))->toBeFalse();
});

it('runs no extra queries when roles are eager loaded on both users', function () {
    $manager = createUserWithRanks(5);
    $target = createUserWithRanks(10);

    DB::enableQueryLog();
    $manager->canManage($target);

    expect(DB::getQueryLog())->toBeEmpty();

    DB::disableQueryLog();
});
