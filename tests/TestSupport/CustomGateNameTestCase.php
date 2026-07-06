<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport;

use Scrapkit\PermissionHierarchy\Tests\TestCase;

class CustomGateNameTestCase extends TestCase
{
    public function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        config()->set('permission-hierarchy.gate', 'acme.manage');
    }
}
