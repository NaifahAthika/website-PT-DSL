<?php

namespace Tests;

use App\Auth\DemoUser;
use App\Services\Kms\DemoStore;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tes memakai database placeholder & disk terpisah → data demo asli tidak tersentuh
        config(['kms.store_path' => storage_path('framework/testing/kms-demo-'.getmypid().'.json')]);
        $this->app->forgetInstance(DemoStore::class);
        Storage::fake(config('kms.uploads.disk'));
        $this->app->make(DemoStore::class)->reset();
    }

    protected function tearDown(): void
    {
        @unlink(config('kms.store_path'));
        @unlink(config('kms.store_path').'.lock');

        parent::tearDown();
    }

    /** Login sebagai akun placeholder (lihat config/kms.php) */
    protected function actingAsDemo(string $email): static
    {
        $row = $this->app->make(DemoStore::class)->table('users')->firstWhere('email', $email);

        return $this->actingAs(new DemoUser($row));
    }
}
