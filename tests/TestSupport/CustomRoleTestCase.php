<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport;

use Scrapkit\PermissionHierarchy\Tests\TestCase;

class CustomRoleTestCase extends TestCase
{
    public function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        config()->set('permission.models.role', CustomRole::class);
    }
}
