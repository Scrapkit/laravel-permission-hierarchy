<?php

use Illuminate\Support\Facades\Gate;

it('does not register the gate when disabled in the config', function () {
    expect(Gate::has('users.manage'))->toBeFalse();
});

it('still exposes the trait methods when the gate is disabled', function () {
    expect(createUserWithRanks(5)->canManage(createUserWithRanks(10)))->toBeTrue();
});

it('keeps the super admin bypass when only the gate is disabled', function () {
    expect(createSuperAdmin()->can('anything'))->toBeTrue();
});
