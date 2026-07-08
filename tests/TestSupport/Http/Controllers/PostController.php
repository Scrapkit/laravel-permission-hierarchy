<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport\Http\Controllers;

use Illuminate\Http\Response;
use Scrapkit\PermissionHierarchy\Http\Controllers\BaseController;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Models\Post;

class PostController extends BaseController
{
    public function index(): Response
    {
        return response()->noContent();
    }

    public function create(): Response
    {
        return response()->noContent();
    }

    public function store(): Response
    {
        return response()->noContent();
    }

    public function show(Post $post): Response
    {
        return response()->noContent();
    }

    public function edit(Post $post): Response
    {
        return response()->noContent();
    }

    public function update(Post $post): Response
    {
        return response()->noContent();
    }

    public function destroy(Post $post): Response
    {
        return response()->noContent();
    }

    public function publish(Post $post): Response
    {
        return response()->noContent();
    }
}
