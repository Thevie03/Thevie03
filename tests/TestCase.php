<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Les vues Tailwind utilisent @vite : les tests ne dépendent pas de public/build
        $this->withoutVite();
    }
}
