<?php

namespace Scrapkit\PermissionHierarchy\Tests\TestSupport;

use Scrapkit\PermissionHierarchy\Tests\TestCase;

class DisabledGateTestCase extends TestCase
{
    public function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        config()->set('permission-hierarchy.register_gate', false);
    }
}
