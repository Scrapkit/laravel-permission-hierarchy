<?php

namespace Scrapkit\PermissionHierarchy;

use Illuminate\Support\Facades\Gate;
use Scrapkit\PermissionHierarchy\Support\SuperAdmin;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class PermissionHierarchyServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-permission-hierarchy')
            ->hasConfigFile()
            ->hasMigration('add_hierarchy_rank_to_roles_table');
    }

    public function packageBooted(): void
    {
        Gate::before(SuperAdmin::bypass(...));

        if (! config('permission-hierarchy.register_gate', true)) {
            return;
        }

        Gate::define(
            config('permission-hierarchy.gate', 'users.manage'),
            fn (object $user, object $target): bool => method_exists($user, 'canManage') && $user->canManage($target),
        );
    }
}
