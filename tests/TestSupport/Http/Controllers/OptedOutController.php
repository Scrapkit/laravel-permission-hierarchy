<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport\Http\Controllers;

use Illuminate\Http\Response;
use Scrapkit\PermissionHierarchy\Http\Controllers\BaseController;

class OptedOutController extends BaseController
{
    protected bool $authorizesResources = false;

    public function index(): Response
    {
        return response()->noContent();
    }
}
