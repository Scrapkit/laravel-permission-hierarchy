<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport\Http\Controllers;

use Illuminate\Http\Response;
use Scrapkit\PermissionHierarchy\Http\Controllers\BaseController;
use Scrapkit\PermissionHierarchy\Tests\TestSupport\Models\Post;

class ExplicitModelController extends BaseController
{
    protected ?string $model = Post::class;

    public function index(): Response
    {
        return response()->noContent();
    }
}
