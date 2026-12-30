<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Checks that the database is the test one before anything else runs. */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        TestDatabase::check();

        return $app;
    }
}
