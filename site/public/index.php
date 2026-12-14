<?php

/*
 * Handles every request that isn't for a file in public/: the API (/api/...), which services call with auth tokens,
 * and the web interface, which administrators sign in to.
 */

require_once(__DIR__ . '/../bootstrap.php');

$app = Slim\Factory\AppFactory::create();
$responseFactory = $app->getResponseFactory();

# Slim runs middleware in the reverse of the order it's added, so the last added runs first.
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->add(new RequireSignInMiddleware($responseFactory));
$app->add(new SameOriginFormMiddleware());
$app->add(new MiddlewareTrailingSlash());

$errorMiddleware = $app->addErrorMiddleware(
    SiteSpecific::getConfig()->getEnvironment()->canShowErrorDetails(),
    false,
    false
);

# Slim's own handler shows the errors SiteErrorHandler doesn't handle itself, such as a crash in a page.
$pageErrorHandler = new Slim\Handlers\ErrorHandler($app->getCallableResolver(), $responseFactory);
$errorMiddleware->setDefaultErrorHandler(new SiteErrorHandler($pageErrorHandler, $responseFactory));

# The API, which the SDK (programster/tls-cert-manager-sdk) and the downloaders use.
ApiAuthTokenAssignmentsController::registerRoutes($app);
ApiAuthTokensController::registerRoutes($app);
ApiCertificatesController::registerRoutes($app);

# The web interface.
AdminsController::registerRoutes($app);
CertificatesController::registerRoutes($app);
DashboardController::registerRoutes($app);
LogController::registerRoutes($app);
PasswordResetController::registerRoutes($app);
SettingsController::registerRoutes($app);
SignInController::registerRoutes($app);
TokensController::registerRoutes($app);

$app->run();
