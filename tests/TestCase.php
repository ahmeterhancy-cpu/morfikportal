<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Testler gerçek public/uploads ve storage/app/private klasörlerine yazmasın
        Storage::fake('public_uploads');
        Storage::fake('local');
    }
}
