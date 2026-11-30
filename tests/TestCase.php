<?php

namespace Tests;

use Database\Seeders\ProductImageSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function refreshApplication(): void
    {
        parent::refreshApplication();

        $this->app->instance(ProductImageSeeder::class, new class extends Seeder
        {
            public function run(): void {}
        });
    }
}
