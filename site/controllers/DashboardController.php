<?php

/*
 * The dashboard, which every administrator lands on after signing in.
 */

use Programster\PgsqlObjects\CacheMode;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

final class DashboardController extends AbstractSlimController
{
    public static function registerRoutes(App $app) : void
    {
        $showDashboard = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleDashboard();
        };

        $app->get('/', $showDashboard);
    }


    private function handleDashboard() : ResponseInterface
    {
        $overviews = CertificateBundleTable::getInstance()->loadAllOverviews();
        $numTokens = count(AuthTokenTable::getInstance()->loadAll(CacheMode::IGNORE_CACHE));
        return $this->createPageResponse(new ViewDashboardPage($overviews, $numTokens, time()), "Dashboard");
    }
}
