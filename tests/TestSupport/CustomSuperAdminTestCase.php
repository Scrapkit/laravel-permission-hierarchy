<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport;

use Scrapkit\PermissionHierarchy\Tests\TestCase;

class CustomSuperAdminTestCase extends TestCase
{
    public function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        config()->set('permission-hierarchy.super_admin_role', 'root');
    }
}
