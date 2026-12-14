<?php

/*
 * The web interface's pages and forms for auth tokens: listing them, creating one (whose secret is shown once),
 * looking at one, revoking it, and choosing which certificate bundles it can use. A token's secret is never shown
 * again after it's created, as only its hash is kept.
 */

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

final class TokensController extends AbstractSlimController
{
    public static function registerRoutes(App $app) : void
    {
        $listTokens = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleListPage();
        };

        $showNewForm = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleNewPage();
        };

        $createToken = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleCreate();
        };

        $showToken = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleTokenPage();
        };

        $revokeToken = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleRevoke();
        };

        $assignBundle = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleAssignBundle();
        };

        $removeBundle = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleRemoveBundle();
        };

        $tokenPath = '/tokens/{id:' . self::UUID_PATTERN . '}';
        $app->get('/tokens', $listTokens);
        $app->get('/tokens/new', $showNewForm);
        $app->post('/tokens', $createToken);
        $app->get($tokenPath, $showToken);
        $app->post("{$tokenPath}/revoke", $revokeToken);
        $app->post("{$tokenPath}/certificates", $assignBundle);
        $app->post("{$tokenPath}/certificates/{bundleId:" . self::UUID_PATTERN . "}/remove", $removeBundle);
    }


    private function handleListPage() : ResponseInterface
    {
        $overviews = AuthTokenTable::getInstance()->loadAllOverviews();
        $page = new ViewTokensPage($overviews, SiteSpecific::getConfig()->getAdminToken());
        return $this->createPageResponse($page, "Auth tokens");
    }


    private function handleNewPage() : ResponseInterface
    {
        $bundles = CertificateBundleTable::getInstance()->loadAllByName();
        $page = new ViewNewTokenPage(TokenFormValues::createEmpty(), "", $bundles);
        return $this->createPageResponse($page, "Create an auth token");
    }


    /**
     * Create the token, and the assignments ticked. The page with its secret is the response itself, rather than a
     * redirect, so the secret is never stored anywhere, even in the session, and it's marked not to be cached.
     */
    private function handleCreate() : ResponseInterface
    {
        $body = $this->readBody();
        $values = TokenFormValues::createEmpty();

        try
        {
            $values = TokenFormValues::createFromFormBody($body);
            $newToken = $this->createTokenWithAssignments($values);
            $token = $newToken->getToken();
            $this->log("Created the auth token \"{$token->getName()}\".", (string) $token->getId());
            $page = new ViewCreatedTokenPage($newToken, $this->getSiteUrl());
            $response = $this->createPageResponse($page, "Created " . $token->getName());
            $response = $response->withHeader('Cache-Control', 'no-store');
        }
        catch (ExceptionInvalidRequest | ExceptionConflict | ExceptionNotFound $exception)
        {
            $bundles = CertificateBundleTable::getInstance()->loadAllByName();
            $page = new ViewNewTokenPage($values, $exception->getMessage(), $bundles);
            $response = $this->createPageResponse($page, "Create an auth token", $exception->getHttpCode());
        }

        return $response;
    }


    private function handleTokenPage() : ResponseInterface
    {
        $token = $this->loadToken();
        $bundleTable = CertificateBundleTable::getInstance();
        $assignedBundles = $bundleTable->loadAssignedToToken((string) $token->getId());
        $assignedIds = [];

        foreach ($assignedBundles as $bundle)
        {
            $assignedIds[] = (string) $bundle->getId();
        }

        $isAssignable = function (CertificateBundleRecord $bundle) use ($token, $assignedIds) : bool {
            return (
                   $token->getLevel()->isLimitedToAssignments()
                && !in_array((string) $bundle->getId(), $assignedIds, true)
            );
        };

        $assignableBundles = $bundleTable->loadAllByName()->filter($isAssignable);
        $page = new ViewTokenPage($token, $assignedBundles, $assignableBundles);
        return $this->createPageResponse($page, $token->getName());
    }


    private function handleRevoke() : ResponseInterface
    {
        $token = $this->loadToken();
        $token->delete();
        $this->log("Revoked the auth token \"{$token->getName()}\".", (string) $token->getId());
        return $this->createRedirectWithFlash("/tokens", FlashToneEnum::SUCCESS, "Revoked {$token->getName()}.");
    }


    private function handleAssignBundle() : ResponseInterface
    {
        $token = $this->loadToken();

        $bundle = self::loadExisting(
            CertificateBundleTable::getInstance(),
            self::readTextField($this->readBody(), 'certificate_bundle_id'),
            "That certificate bundle does not exist. It may have been deleted.",
            ErrorCodeEnum::NO_SUCH_CERTIFICATE_BUNDLE
        );

        try
        {
            AuthTokenAssignmentRecord::createAssignment($token, $bundle);
            $this->log("Gave the certificate bundle \"{$bundle->getName()}\" to \"{$token->getName()}\".", $token);
            $message = "It can now use {$bundle->getName()}.";
            $response = $this->createRedirectWithFlash($this->getTokenPath(), FlashToneEnum::SUCCESS, $message);
        }
        catch (ExceptionInvalidRequest | ExceptionConflict $exception)
        {
            $message = $exception->getMessage();
            $response = $this->createRedirectWithFlash($this->getTokenPath(), FlashToneEnum::DANGER, $message);
        }

        return $response;
    }


    private function handleRemoveBundle() : ResponseInterface
    {
        $token = $this->loadToken();
        $bundleId = $this->getStringArg('bundleId');
        AuthTokenAssignmentTable::getInstance()->unassign((string) $token->getId(), $bundleId);
        $this->log("Took a certificate bundle away from the auth token \"{$token->getName()}\".", $token, $bundleId);
        $message = "It can no longer use that certificate bundle.";
        return $this->createRedirectWithFlash($this->getTokenPath(), FlashToneEnum::SUCCESS, $message);
    }


    /**
     * @throws ExceptionInvalidRequest - if a field is invalid, or bundles were ticked for a level that can use every
     * bundle.
     *
     * @throws ExceptionConflict - if another token already has the name.
     * @throws ExceptionNotFound - if a ticked bundle has been deleted since the form was shown.
     */
    private function createTokenWithAssignments(TokenFormValues $values) : NewAuthToken
    {
        $bundleIds = $values->getBundleIds();

        if (count($bundleIds) > 0 && !$values->getLevel()->isLimitedToAssignments())
        {
            $message = "{$values->getLevel()->getLabel()} tokens can use every certificate bundle, so untick them.";
            throw new ExceptionInvalidRequest($message, ErrorCodeEnum::CANNOT_BE_ASSIGNED);
        }

        # Every ticked bundle is loaded first, so a missing one stops it before anything is created.
        $bundles = [];

        foreach ($bundleIds as $bundleId)
        {
            $bundles[] = self::loadExisting(
                CertificateBundleTable::getInstance(),
                $bundleId,
                "A certificate bundle that was ticked has been deleted. Please check them again.",
                ErrorCodeEnum::NO_SUCH_CERTIFICATE_BUNDLE
            );
        }

        $newToken = AuthTokenRecord::createWithNewSecret(
            $values->getName(),
            $values->getDescription(),
            $values->getLevel()
        );

        foreach ($bundles as $bundle)
        {
            AuthTokenAssignmentRecord::createAssignment($newToken->getToken(), $bundle);
        }

        return $newToken;
    }


    /**
     * @throws ExceptionNotFound - if there's no token with the route's ID.
     */
    private function loadToken() : AuthTokenRecord
    {
        return self::loadExisting(
            AuthTokenTable::getInstance(),
            $this->getStringArg('id'),
            "That auth token does not exist. It may have been revoked.",
            ErrorCodeEnum::NO_SUCH_AUTH_TOKEN
        );
    }


    private function getTokenPath() : string
    {
        return "/tokens/" . $this->getStringArg('id');
    }


    /**
     * The address the site was reached at, e.g. "https://certs.example.com", for a new token's settings.
     */
    private function getSiteUrl() : string
    {
        $uri = $this->m_request->getUri();
        $isHttps = ($uri->getScheme() === 'https' || $this->m_request->getHeaderLine('X-Forwarded-Proto') === 'https');
        $port = $uri->getPort();
        $hasDefaultPort = ($port === null || $port === 80 || $port === 443);
        return ($isHttps ? "https" : "http") . "://" . $uri->getHost() . ($hasDefaultPort ? "" : ":{$port}");
    }


    /**
     * Log a change to a token, with who made it.
     */
    private function log(string $message, AuthTokenRecord|string $token, string $bundleId = "") : void
    {
        $context = [
            'token_id' => is_string($token) ? $token : (string) $token->getId(),
            'admin_id' => (string) SignedInAdmin::getFromRequest($this->m_request)->getId(),
        ];

        if ($bundleId !== "")
        {
            $context['certificate_bundle_id'] = $bundleId;
        }

        SiteSpecific::getLogger()->info($message, $context);
    }
}
