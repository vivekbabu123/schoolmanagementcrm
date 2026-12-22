<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    // RefreshDatabase drops every table. Refuse to run against anything that
    // isn't clearly a throwaway test database, so a misconfigured env can
    // never wipe the real institute_crm data. Runs after the app boots but
    // before the traits (and so before any migration) are set up.
    protected function setUpTraits()
    {
        if (in_array(RefreshDatabase::class, class_uses_recursive(static::class), true)) {
            $name = (string) DB::connection()->getDatabaseName();

            if ($name !== ':memory:' && ! str_ends_with($name, '_test')) {
                throw new RuntimeException("Refusing to reset database [{$name}]: test databases must end in _test.");
            }
        }

        return parent::setUpTraits();
    }
}
