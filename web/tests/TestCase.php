<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Testleri belirli bir gun ve saatte calistirmak icin:
        //   TEST_NOW="2026-11-08 12:00:00" php artisan test
        // Testlerin haftanin her gunu ve gun sonunda da gectigini kontrol etmek icindir.
        if ($now = getenv('TEST_NOW')) {
            Carbon::setTestNow($now);
        }
    }
}
