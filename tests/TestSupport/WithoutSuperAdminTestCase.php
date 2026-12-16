<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport;

use Scrapkit\PermissionHierarchy\Tests\TestCase;

class WithoutSuperAdminTestCase extends TestCase
{
    public function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        config()->set('permission-hierarchy.super_admin_role', null);
    }
}
