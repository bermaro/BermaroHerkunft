<?php

namespace BermaroHerkunft\Providers;

use BermaroHerkunft\Crons\AufraeumenCron;
use BermaroHerkunft\Helpers\HerkunftConfig;
use BermaroHerkunft\Services\HerkunftService;
use Plenty\Modules\Cron\Services\CronContainer;
use Plenty\Modules\Order\Events\OrderCreated;
use Plenty\Modules\Webshop\Consent\Contracts\ConsentRepositoryContract;
use Plenty\Plugin\Events\Dispatcher;
use Plenty\Plugin\Log\Loggable;
use Plenty\Plugin\ServiceProvider;

/**
 * Meldet das Plugin bei Plenty an.
 */
class BermaroHerkunftServiceProvider extends ServiceProvider
{
    use Loggable;

    /**
     * Adressen des Plugins anmelden
     */
    public function register()
    {
        $this->getApplication()->register(BermaroHerkunftRouteServiceProvider::class);
    }

    /**
     * Täglichen Lauf, Eintrag im Cookie-Banner und Merker für neue Bestellungen anmelden
     *
     * @param CronContainer $cronContainer
     * @param Dispatcher    $dispatcher
     */
    public function boot(CronContainer $cronContainer, Dispatcher $dispatcher)
    {
        $cronContainer->add(CronContainer::DAILY, AufraeumenCron::class);

        try {
            /** @var HerkunftConfig $config */
            $config = pluginApp(HerkunftConfig::class);
            if (!$config->istAktiv()) {
                return;
            }
            $this->meldeZustimmungAn();
        } catch (\Throwable $exception) {
            $this->getLogger(__METHOD__)->error('BermaroHerkunft::Log.startFehler', ['message' => $exception->getMessage()]);
            return;
        }

        $dispatcher->listen(OrderCreated::class, function ($event) {
            try {
                $order = $event->getOrder();
                $auftragId = is_object($order) ? (int)$order->id : 0;
                if ($auftragId > 0) {
                    /** @var HerkunftService $herkunftService */
                    $herkunftService = pluginApp(HerkunftService::class);
                    $herkunftService->merkeAuftrag($auftragId);
                }
            } catch (\Throwable $exception) {
                // Aufträge ohne Kunden-Sitzung (z. B. Amazon-Import) sind in Ordnung
            }
        }, 0);
    }

    /**
     * Eigener Eintrag in der Gruppe "Statistik" des Cookie-Banners. Ohne Zustimmung passiert nichts.
     */
    private function meldeZustimmungAn()
    {
        /** @var ConsentRepositoryContract $zustimmungen */
        $zustimmungen = pluginApp(ConsentRepositoryContract::class);
        $zustimmungen->registerConsent(
            HerkunftConfig::ZUSTIMMUNG_SCHLUESSEL,
            'BermaroHerkunft::Consent.label',
            [
                'description' => 'BermaroHerkunft::Consent.description',
                'provider'    => 'BermaroHerkunft::Consent.provider',
                'lifespan'    => 'BermaroHerkunft::Consent.lifespan',
                'policyUrl'   => 'BermaroHerkunft::Consent.policyUrl',
                'group'       => HerkunftConfig::ZUSTIMMUNG_GRUPPE,
                'necessary'   => false,
                'isOptOut'    => false,
                'position'    => 405,
                'cookieNames' => ['bermaro_herkunft']
            ]
        );
    }
}
