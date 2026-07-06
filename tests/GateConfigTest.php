<?php

use Illuminate\Support\Facades\Gate;

it('registers the gate under the configured ability name', function () {
    expect(Gate::has('acme.manage'))->toBeTrue()
        ->and(Gate::has('users.manage'))->toBeFalse();
});

it('applies the hierarchy rule through the configured ability', function () {
    expect(createUserWithRanks(10)->can('acme.manage', createUserWithRanks(5)))->toBeTrue()
        ->and(createUserWithRanks(5)->can('acme.manage', createUserWithRanks(5)))->toBeFalse();
});
