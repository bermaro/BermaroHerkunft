<?php

namespace BermaroHerkunft\Helpers;

use IO\Extensions\Constants\ShopUrls;
use IO\Helper\RouteConfig;
use IO\Services\TemplateService;
use Plenty\Plugin\Application;
use Plenty\Plugin\ConfigRepository;

/**
 * Liest die Einstellungen des Plugins und erkennt die Bestellbestätigung.
 */
class HerkunftConfig
{
    /** Gruppe im Cookie-Banner ("tracking" heißt im Shop "Statistik") */
    const ZUSTIMMUNG_GRUPPE = 'tracking';

    /** Eigener Eintrag im Cookie-Banner */
    const ZUSTIMMUNG_SCHLUESSEL = 'bermaroherkunft';

    /** @var ConfigRepository */
    private $config;

    /**
     * @param ConfigRepository $config
     */
    public function __construct(ConfigRepository $config)
    {
        $this->config = $config;
    }

    /**
     * Ist die Auswertung eingeschaltet und sind wir im richtigen Shop?
     *
     * @return bool
     */
    public function istAktiv(): bool
    {
        $gewuenschterShop = (int)$this->config->get('BermaroHerkunft.general.plentyId', 0);

        return $this->liesSchalter('general.active', false)
            && $gewuenschterShop > 0
            && $gewuenschterShop === $this->plentyId();
    }

    /**
     * Läuft das Plugin im Testbetrieb? Im Zweifel ja, damit nie versehentlich echte Zahlen entstehen.
     *
     * @return bool
     */
    public function istTestbetrieb(): bool
    {
        return $this->liesSchalter('general.testMode', true);
    }

    /**
     * Nummer des aktuellen Shops, z. B. 22871 für lackier-bedarf.info.
     * Kommt direkt von Plenty und nicht aus dem IO-Plugin: Beim Start des Plugins ist IO noch nicht geladen.
     *
     * @return int
     */
    public function plentyId(): int
    {
        /** @var Application $app */
        $app = pluginApp(Application::class);

        return (int)$app->getPlentyId();
    }

    /**
     * Wird gerade die Bestellbestätigung angezeigt?
     *
     * @return bool
     */
    public function istBestellbestaetigung(): bool
    {
        $vorlage = (string)TemplateService::$currentTemplate;
        if (strpos($vorlage, 'tpl.confirmation') === 0) {
            return true;
        }

        // Ist die Bestellbestätigung mit dem ShopBuilder gebaut, meldet der Shop nur eine
        // allgemeine Kategorie-Vorlage. Dann entscheidet die Adresse, wie im Shop selbst.
        if (strpos($vorlage, 'tpl.category') === 0) {
            /** @var ShopUrls $shopUrls */
            $shopUrls = pluginApp(ShopUrls::class);

            return (bool)$shopUrls->is(RouteConfig::CONFIRMATION);
        }

        return false;
    }

    /**
     * Plenty liefert Schalter je nach Stelle als true, "true", "1" oder 1.
     *
     * @param string $schluessel
     * @param bool   $standard
     * @return bool
     */
    private function liesSchalter(string $schluessel, bool $standard): bool
    {
        $wert = $this->config->get('BermaroHerkunft.' . $schluessel, $standard);

        // Fehlt der Eintrag, gilt der sichere Standard
        if ($wert === null || $wert === '') {
            return $standard;
        }

        return $wert === true || $wert === 1 || $wert === '1' || $wert === 'true';
    }
}
