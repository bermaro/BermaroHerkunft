<?php

namespace BermaroHerkunft\Migrations;

use BermaroHerkunft\Models\Herkunft;
use Plenty\Modules\Plugin\DataBase\Contracts\Migrate;

/**
 * Legt beim ersten Bereitstellen die eigene Tabelle des Plugins an.
 */
class TabelleAnlegen
{
    /**
     * @param Migrate $migrate
     */
    public function run(Migrate $migrate)
    {
        $migrate->createTable(Herkunft::class);
    }
}
