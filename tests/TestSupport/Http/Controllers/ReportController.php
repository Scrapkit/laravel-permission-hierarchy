<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport\Http\Controllers;

use Illuminate\Http\Response;
use Scrapkit\PermissionHierarchy\Http\Controllers\BaseController;

class ReportController extends BaseController
{
    public function index(): Response
    {
        return response()->noContent();
    }
}
