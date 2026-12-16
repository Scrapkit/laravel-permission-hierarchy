<?php

it('uses the configured super admin role name', function () {
    $root = createUser()->assignRole(createRole(0, 'root'));
    $other = createUser()->assignRole(createRole(1, 'superAdmin'));

    expect($root->isSuperAdmin())->toBeTrue()
        ->and($other->isSuperAdmin())->toBeFalse()
        ->and($root->can('anything'))->toBeTrue()
        ->and($other->can('anything'))->toBeFalse();
});
