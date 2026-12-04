<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Seguro: las pruebas vacían la base de datos (RefreshDatabase), así que
     * nunca deben ejecutarse sobre la base principal. Si la base configurada
     * no termina en "_test", se detienen antes de tocar nada.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $baseDeDatos = (string) $app['config']->get('database.connections.'.$app['config']->get('database.default').'.database');

        if (! str_ends_with($baseDeDatos, '_test')) {
            throw new RuntimeException("Las pruebas se detuvieron: la base de datos \"{$baseDeDatos}\" no termina en \"_test\".");
        }

        return $app;
    }
}
