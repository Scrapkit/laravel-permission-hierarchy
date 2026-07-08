<?php

use Scrapkit\PermissionHierarchy\Http\Controllers\BaseController;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\AltModels\Post as AltPost;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Http\Controllers\ExplicitModelController;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Http\Controllers\OptedOutController;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Http\Controllers\PostController;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Http\Controllers\ReportController;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Models\Post;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Policies\PostPolicy;

it('registers the exact resource ability map as can middleware', function () {
    $middleware = collect((new PostController)->getMiddleware())
        ->mapWithKeys(fn (array $registration) => [
            $registration['middleware'] => $registration['options']['only'],
        ])
        ->all();

    expect($middleware)->toBe([
        'can:viewAny,'.Post::class => ['index'],
        'can:view,post' => ['show'],
        'can:create,'.Post::class => ['create', 'store'],
        'can:update,post' => ['edit', 'update'],
        'can:delete,post' => ['destroy'],
    ]);
});

it('prefers the explicit model property over deduction', function () {
    $middleware = collect((new ExplicitModelController)->getMiddleware())->pluck('middleware');

    expect($middleware)->toContain('can:viewAny,'.Post::class);
});

it('authorizes routes of a controller with an explicit model', function () {
    $this->actingAs(createUser(['name' => 'authorized']));
    $this->get('/explicit')->assertSuccessful();

    expect(PostPolicy::$checks)->toHaveCount(1)
        ->and(PostPolicy::$checks[0][0])->toBe('viewAny');

    PostPolicy::$checks = [];

    $this->actingAs(createUser());
    $this->get('/explicit')->assertForbidden();
});

it('skips authorization entirely when opted out', function () {
    expect((new OptedOutController)->getMiddleware())->toBeEmpty();

    $this->actingAs(createUser());
    $this->get('/opted-out')->assertSuccessful();

    expect(PostPolicy::$checks)->toBeEmpty();
});

it('throws at request time when the model cannot be deduced', function () {
    $this->withoutExceptionHandling();
    $this->actingAs(createUser(['name' => 'authorized']));

    expect(fn () => $this->get('/reports'))
        ->toThrow(RuntimeException::class, 'Unable to deduce the model class');
});

it('keeps route:list working with an undeducible controller registered', function () {
    $this->artisan('route:list')->assertSuccessful();
});

it('resolves through the configured namespaces in order', function () {
    config()->set('permission-hierarchy.model_namespaces', [
        'Scrapkit\\PermissionHierarchy\\Tests\\TestSupport\\AltModels',
        'Scrapkit\\PermissionHierarchy\\Tests\\TestSupport\\Models',
    ]);

    $middleware = collect((new PostController)->getMiddleware())->pluck('middleware');

    expect($middleware)->toContain('can:viewAny,'.AltPost::class)
        ->not->toContain('can:viewAny,'.Post::class);
});

it('skips configured namespaces without a matching class', function () {
    config()->set('permission-hierarchy.model_namespaces', [
        'Scrapkit\\PermissionHierarchy\\Tests\\TestSupport\\Missing',
        'Scrapkit\\PermissionHierarchy\\Tests\\TestSupport\\Models',
    ]);

    $middleware = collect((new PostController)->getMiddleware())->pluck('middleware');

    expect($middleware)->toContain('can:viewAny,'.Post::class);
});

it('registers a throwing middleware when no namespace contains the model', function () {
    $middleware = (new ReportController)->getMiddleware();

    expect($middleware)->toHaveCount(1)
        ->and($middleware[0]['middleware'])->toBeInstanceOf(Closure::class);
});

it('registers a throwing middleware when the controller name has no Controller suffix', function () {
    $controller = new class extends BaseController {};

    $middleware = $controller->getMiddleware();

    expect($middleware)->toHaveCount(1)
        ->and($middleware[0]['middleware'])->toBeInstanceOf(Closure::class);
});
