<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['logging.channels.activity.path' => sys_get_temp_dir().'/activity-test-'.uniqid('', true).'.log']);
    }

    protected function tearDown(): void
    {
        File::delete(File::glob(str_replace('.log', '-*.log', config('logging.channels.activity.path'))));

        parent::tearDown();
    }
}
