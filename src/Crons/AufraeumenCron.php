<?php

namespace BermaroHerkunft\Crons;

use BermaroHerkunft\Services\HerkunftService;
use Plenty\Modules\Cron\Contracts\CronHandler;
use Plenty\Plugin\Log\Loggable;

/**
 * Läuft einmal täglich und löscht Einträge nach Ablauf der Aufbewahrungszeit.
 */
class AufraeumenCron extends CronHandler
{
    use Loggable;

    /**
     * Wird von Plenty einmal täglich gestartet
     */
    public function handle()
    {
        try {
            /** @var HerkunftService $herkunftService */
            $herkunftService = pluginApp(HerkunftService::class);
            $herkunftService->loescheAlte();
        } catch (\Throwable $exception) {
            $this->getLogger(__METHOD__)->error('BermaroHerkunft::Log.loeschFehler', ['message' => $exception->getMessage()]);
        }
    }
}
