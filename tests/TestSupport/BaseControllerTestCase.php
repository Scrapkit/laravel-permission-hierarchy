<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Scrapkit\PermissionHierarchy\Tests\TestCase;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Http\Controllers\ExplicitModelController;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Http\Controllers\OptedOutController;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Http\Controllers\PostController;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Http\Controllers\ReportController;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Models\Post;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Policies\PostPolicy;

class BaseControllerTestCase extends TestCase
{
    public function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        config()->set('permission-hierarchy.model_namespaces', [
            'Scrapkit\\PermissionHierarchy\\Tests\\TestSupport\\Models',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Gate::policy(Post::class, PostPolicy::class);
        PostPolicy::$checks = [];
    }

    protected function defineDatabaseMigrations(): void
    {
        parent::defineDatabaseMigrations();

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->timestamps();
        });
    }

    protected function defineRoutes($router)
    {
        $router->middleware(SubstituteBindings::class)->group(function () use ($router) {
            $router->resource('posts', PostController::class);
            $router->post('posts/{post}/publish', [PostController::class, 'publish']);
            $router->get('explicit', [ExplicitModelController::class, 'index']);
            $router->get('opted-out', [OptedOutController::class, 'index']);
            $router->get('reports', [ReportController::class, 'index']);
        });
    }
}
