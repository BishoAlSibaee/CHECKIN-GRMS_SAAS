<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // never talk to a real Firebase from a test: a fake address and no service account,
        // the tests that need one set it themselves
        config([
          'services.firebase.database_url' => 'https://test-database.firebaseio.com',
          'services.firebase.credentials_file' => null,
        ]);
    }
}
