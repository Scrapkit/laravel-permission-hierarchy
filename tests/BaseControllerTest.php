<?php

use Scrapkit\PermissionHierarchy\Tests\TestSupport\Models\Post;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Policies\PostPolicy;

dataset('resource abilities', [
    'index' => ['get', '/posts', 'viewAny'],
    'create' => ['get', '/posts/create', 'create'],
    'store' => ['post', '/posts', 'create'],
    'show' => ['get', '/posts/{post}', 'view'],
    'edit' => ['get', '/posts/{post}/edit', 'update'],
    'update' => ['put', '/posts/{post}', 'update'],
    'destroy' => ['delete', '/posts/{post}', 'delete'],
]);

it('authorizes the mapped ability and lets a granted user through', function (string $method, string $uri, string $ability) {
    $post = Post::create(['title' => 'Hello']);
    $uri = str_replace('{post}', (string) $post->id, $uri);

    $this->actingAs(createUser(['name' => 'authorized']));

    $this->{$method}($uri)->assertSuccessful();

    expect(PostPolicy::$checks)->toHaveCount(1)
        ->and(PostPolicy::$checks[0][0])->toBe($ability);
})->with('resource abilities');

it('denies a user the policy rejects', function (string $method, string $uri, string $ability) {
    $post = Post::create(['title' => 'Hello']);
    $uri = str_replace('{post}', (string) $post->id, $uri);

    $this->actingAs(createUser());

    $this->{$method}($uri)->assertForbidden();
})->with('resource abilities');

it('passes the route-bound model to the policy', function () {
    $post = Post::create(['title' => 'Hello']);

    $this->actingAs(createUser(['name' => 'authorized']));

    $this->put("/posts/{$post->id}")->assertSuccessful();

    [$ability, $model] = PostPolicy::$checks[0];

    expect($ability)->toBe('update')
        ->and($model)->toBeInstanceOf(Post::class)
        ->and($model->is($post))->toBeTrue();
});

it('leaves methods outside the ability map unauthorized', function () {
    $post = Post::create(['title' => 'Hello']);

    $this->actingAs(createUser());

    $this->post("/posts/{$post->id}/publish")->assertSuccessful();

    expect(PostPolicy::$checks)->toBeEmpty();
});

it('denies guests on a protected route', function () {
    $this->get('/posts')->assertForbidden();
});
