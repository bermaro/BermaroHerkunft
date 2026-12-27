<?php

namespace BermaroHerkunft\Controllers;

use BermaroHerkunft\Helpers\HerkunftConfig;
use BermaroHerkunft\Services\HerkunftService;
use Plenty\Plugin\Controller;
use Plenty\Plugin\Http\Request;
use Plenty\Plugin\Http\Response;
use Plenty\Plugin\Log\Loggable;

/**
 * Nimmt auf der Bestellbestätigung die Werbequelle entgegen.
 * Das Skript ruft diese Adresse nur auf, wenn der Besucher zugestimmt hat.
 */
class HerkunftController extends Controller
{
    use Loggable;

    /** Diese Felder werden angenommen, alles andere wird ignoriert */
    const FELDER = [
        'quelle', 'medium', 'kampagne', 'kampagneId',
        'erstQuelle', 'erstMedium', 'erstKampagne', 'erstKampagneId'
    ];

    /**
     * @param Request         $request
     * @param Response        $response
     * @param HerkunftConfig  $config
     * @param HerkunftService $herkunftService
     * @return Response
     */
    public function speichern(Request $request, Response $response, HerkunftConfig $config, HerkunftService $herkunftService)
    {
        $gespeichert = false;
        try {
            if ($config->istAktiv()) {
                $angaben = [];
                foreach (self::FELDER as $feld) {
                    $angaben[$feld] = $request->get($feld, '');
                }
                $gespeichert = $herkunftService->speichere($angaben, $config->plentyId(), $config->istTestbetrieb());
            }
        } catch (\Throwable $exception) {
            $this->getLogger(__METHOD__)->error('BermaroHerkunft::Log.speicherFehler', ['message' => $exception->getMessage()]);
        }

        return $response->make(json_encode(['gespeichert' => $gespeichert]), 200, [
            'Content-Type'  => 'application/json',
            'Cache-Control' => 'no-store'
        ]);
    }
}
