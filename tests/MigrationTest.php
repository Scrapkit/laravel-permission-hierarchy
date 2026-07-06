<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

it('adds the hierarchy rank column to the roles table', function () {
    expect(Schema::hasColumn(config('permission.table_names.roles'), 'hierarchy_rank'))->toBeTrue();
});

it('drops the hierarchy rank column on rollback', function () {
    $migration = include __DIR__.'/../database/migrations/add_hierarchy_rank_to_roles_table.php.stub';

    $migration->down();

    expect(Schema::hasColumn(config('permission.table_names.roles'), 'hierarchy_rank'))->toBeFalse();
});

it('targets the roles table configured in spatie permission', function () {
    config()->set('permission.table_names.roles', 'custom_roles');

    Schema::create('custom_roles', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('guard_name');
        $table->timestamps();
    });

    $migration = include __DIR__.'/../database/migrations/add_hierarchy_rank_to_roles_table.php.stub';

    $migration->up();

    expect(Schema::hasColumn('custom_roles', 'hierarchy_rank'))->toBeTrue();
});
