<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Lampiran & berkas seeder ditulis ke disk palsu → berkas asli di storage tidak tersentuh
        Storage::fake(config('kms.uploads.disk'));
    }

    /** Login sebagai akun uji dari Database\Seeders\UserSeeder (butuh $seed = true) */
    protected function actingAsDemo(string $email): static
    {
        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }
}
