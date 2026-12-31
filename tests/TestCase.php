<?php

namespace Tests;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // SiteSetting caches rows for the life of a request; tests share one process.
        (new \ReflectionProperty(SiteSetting::class, 'cache'))->setValue(null, null);
    }
}
