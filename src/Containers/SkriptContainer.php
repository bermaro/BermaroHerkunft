<?php

namespace BermaroHerkunft\Containers;

use BermaroHerkunft\Helpers\HerkunftConfig;
use IO\Helper\Utils;
use Plenty\Plugin\Log\Loggable;
use Plenty\Plugin\Templates\Twig;

/**
 * Inhalt für den Container "Ceres::Script.AfterScriptsLoaded": bindet das Skript des Plugins ein.
 */
class SkriptContainer
{
    use Loggable;

    /** Bei jeder Änderung am Skript erhöhen, damit Browser die neue Fassung laden */
    const VERSION = '1.0.0';

    /**
     * @param Twig $twig
     * @return string
     */
    public function call(Twig $twig)
    {
        try {
            /** @var HerkunftConfig $config */
            $config = pluginApp(HerkunftConfig::class);
            if (!$config->istAktiv() || Utils::isShopBuilder()) {
                return '';
            }

            return $twig->render('BermaroHerkunft::Skript', [
                'version'    => self::VERSION,
                'zustimmung' => HerkunftConfig::ZUSTIMMUNG_GRUPPE . '.' . HerkunftConfig::ZUSTIMMUNG_SCHLUESSEL,
                'bestellung' => $config->istBestellbestaetigung() ? '1' : '0'
            ]);
        } catch (\Throwable $exception) {
            // Ein Fehler in der Auswertung darf den Shop niemals lahmlegen
            $this->getLogger(__METHOD__)->error('BermaroHerkunft::Log.containerFehler', ['message' => $exception->getMessage()]);
            return '';
        }
    }
}
