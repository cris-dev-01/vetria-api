<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuse to run against anything but a disposable database.
     *
     * Traits like RefreshDatabase run `migrate:fresh`, which drops every table. A cached config
     * (`bootstrap/cache/config.php`) ignores phpunit.xml / .env.testing and points the tests at the real database.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = (string) $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if ($database !== ':memory:' && ! str_ends_with($database, '_testing')) {
            throw new RuntimeException(sprintf(
                'Tests abortados: la conexión "%s" apunta a la base "%s", que no es de pruebas (:memory: o *_testing). '
                .'Si existe bootstrap/cache/config.php, elimínalo con `php artisan config:clear` y revisa .env.testing / phpunit.xml.',
                $connection,
                $database,
            ));
        }

        return $app;
    }
}
