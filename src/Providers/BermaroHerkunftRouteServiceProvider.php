<?php

namespace BermaroHerkunft\Providers;

use Plenty\Plugin\RouteServiceProvider;
use Plenty\Plugin\Routing\ApiRouter;
use Plenty\Plugin\Routing\Router;

/**
 * Adressen des Plugins.
 */
class BermaroHerkunftRouteServiceProvider extends RouteServiceProvider
{
    /**
     * @param Router    $router
     * @param ApiRouter $api
     */
    public function map(Router $router, ApiRouter $api)
    {
        // Öffentlich im Shop, wirkt nur direkt nach einer eigenen Bestellung
        $router->post('bermaro-herkunft/speichern', 'BermaroHerkunft\Controllers\HerkunftController@speichern');

        // Nur mit Plenty-Anmeldung: /rest/bermaro-herkunft/auftraege
        $api->version(['v1'], ['middleware' => ['oauth']], function ($router) {
            $router->get('bermaro-herkunft/auftraege', ['uses' => 'BermaroHerkunft\Controllers\BerichtController@auftraege']);
        });
    }
}
