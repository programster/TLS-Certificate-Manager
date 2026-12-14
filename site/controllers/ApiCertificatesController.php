<?php

/*
 * The API's endpoints for certificate bundles:
 *
 * - GET /api/certs lists the bundles the token may read, without their contents, with the tokens each is assigned to.
 * - POST /api/certs creates a bundle (admin and certificate creator tokens). A certificate creator token is assigned
 *   the bundles it creates, so it can update them later.
 * - GET /api/certs/{id} gets a bundle, private key and all, if the token may read it.
 * - PATCH /api/certs/{id} updates any of a bundle's name, cert, chain, fullchain and private key, e.g. with a renewed
 *   certificate (admin tokens, and certificate creator tokens it's assigned to).
 * - DELETE /api/certs/{id} deletes a bundle (admin tokens).
 */

use Programster\Http\HttpCode;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

final class ApiCertificatesController extends AbstractSlimController
{
    private const string NO_SUCH_BUNDLE_MESSAGE = "That certificate bundle does not exist.";


    public static function registerRoutes(App $app) : void
    {
        $anyToken = new MiddlewareTokenAuth(ApiAccessEnum::ANY_TOKEN);

        $listBundles = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleListBundles();
        };

        $createBundle = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleCreateBundle();
        };

        $getBundle = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleGetBundle();
        };

        $updateBundle = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleUpdateBundle();
        };

        $deleteBundle = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleDeleteBundle();
        };

        $bundlePath = '/api/certs/{id:' . self::UUID_PATTERN . '}';
        $app->get('/api/certs', $listBundles)->add($anyToken);
        $app->post('/api/certs', $createBundle)->add($anyToken);
        $app->get($bundlePath, $getBundle)->add($anyToken);
        $app->patch($bundlePath, $updateBundle)->add($anyToken);
        $app->delete($bundlePath, $deleteBundle)->add($anyToken);
    }


    private function handleListBundles() : ResponseInterface
    {
        $caller = ApiCaller::getFromRequest($this->m_request);
        $responseData = [];

        foreach (CertificateBundleTable::getInstance()->loadReadableBy($caller) as $bundle)
        {
            $serializedTokens = [];

            foreach (AuthTokenTable::getInstance()->loadAssignedToBundle((string) $bundle->getId()) as $token)
            {
                $serializedTokens[] = $token->toPublicArray();
            }

            $responseData[] = [
                'id' => (string) $bundle->getId(),
                'name' => $bundle->getName(),
                'auth_tokens' => $serializedTokens,
            ];
        }

        return SlimLib::createJsonResponse($this->m_response, $responseData);
    }


    /**
     * @throws ExceptionForbiddenRequest - if the token may not create bundles.
     * @throws ExceptionInvalidRequest - if a field is missing or invalid.
     * @throws ExceptionConflict - if there's already a bundle with the ID.
     */
    private function handleCreateBundle() : ResponseInterface
    {
        $caller = ApiCaller::getFromRequest($this->m_request);

        if (!$caller->canCreateBundles())
        {
            $message = "You need to have an admin or creator token to create certificates.";
            throw new ExceptionForbiddenRequest($message, ErrorCodeEnum::PERMISSION_DENIED);
        }

        $body = $this->readBody();
        self::readRequiredFields($body, 'id', 'name', 'cert', 'chain', 'fullchain', 'private_key');

        $contents = new CertificateContents(
            self::readPemField($body, 'cert'),
            self::readPemField($body, 'chain'),
            self::readPemField($body, 'fullchain'),
            self::readPemField($body, 'private_key')
        );

        $bundle = CertificateBundleRecord::createNew(
            self::readTextField($body, 'id'),
            self::readTextField($body, 'name'),
            $contents
        );

        # The admin token set in the environment isn't in the database, so it can't be assigned anything, and doesn't
        # need to be, as it can change every bundle.
        if ($caller->getLevel()->isLimitedToAssignments() && !$caller->isEnvironmentToken())
        {
            $token = AuthTokenTable::getInstance()->load($caller->getTokenId());
            AuthTokenAssignmentRecord::createAssignment($token, $bundle);
        }

        $context = ['certificate_bundle_id' => (string) $bundle->getId(), 'by_token_id' => $caller->getTokenId()];
        SiteSpecific::getLogger()->info("Created the certificate bundle \"{$bundle->getName()}\".", $context);
        $responseData = ['message' => "Certificate bundle created."];
        return SlimLib::createJsonResponse($this->m_response, $responseData, HttpCode::CREATED);
    }


    /**
     * @throws ExceptionNotFound - if there's no such bundle.
     * @throws ExceptionForbiddenRequest - if the token may not read it.
     */
    private function handleGetBundle() : ResponseInterface
    {
        $bundle = $this->loadBundle();

        if (!ApiCaller::getFromRequest($this->m_request)->canReadBundle($bundle))
        {
            $message = "You do not have permission to read this certificate.";
            throw new ExceptionForbiddenRequest($message, ErrorCodeEnum::PERMISSION_DENIED);
        }

        $contents = $bundle->getContents();

        $responseData = [
            'id' => (string) $bundle->getId(),
            'name' => $bundle->getName(),
            'cert' => $contents->getCert(),
            'chain' => $contents->getChain(),
            'fullchain' => $contents->getFullchain(),
            'private_key' => $contents->getPrivateKey(),
        ];

        return SlimLib::createJsonResponse($this->m_response, $responseData);
    }


    /**
     * @throws ExceptionNotFound - if there's no such bundle.
     * @throws ExceptionForbiddenRequest - if the token may not change it.
     * @throws ExceptionInvalidRequest - if a field is invalid.
     */
    private function handleUpdateBundle() : ResponseInterface
    {
        $bundle = $this->loadBundle();
        $caller = ApiCaller::getFromRequest($this->m_request);

        if (!$caller->canChangeBundle($bundle))
        {
            $message = "You do not have permission to update this certificate.";
            throw new ExceptionForbiddenRequest($message, ErrorCodeEnum::PERMISSION_DENIED);
        }

        $body = $this->readBody();

        $newContents = $bundle->getContents()->withParts(
            array_key_exists('cert', $body) ? self::readPemField($body, 'cert') : null,
            array_key_exists('chain', $body) ? self::readPemField($body, 'chain') : null,
            array_key_exists('fullchain', $body) ? self::readPemField($body, 'fullchain') : null,
            array_key_exists('private_key', $body) ? self::readPemField($body, 'private_key') : null
        );

        if (array_key_exists('name', $body))
        {
            $bundle->rename(self::readTextField($body, 'name'));
        }

        $bundle->replaceContents($newContents);
        $context = ['certificate_bundle_id' => (string) $bundle->getId(), 'by_token_id' => $caller->getTokenId()];
        SiteSpecific::getLogger()->info("Updated the certificate bundle \"{$bundle->getName()}\".", $context);
        return SlimLib::createJsonResponse($this->m_response, ['message' => "Certificate bundle updated."]);
    }


    /**
     * Delete a bundle, as an admin token, or a certificate creator that's been given it (as it is each one it creates).
     * @throws ExceptionNotFound - if there's no such bundle.
     * @throws ExceptionForbiddenRequest - if the token may not delete it.
     */
    private function handleDeleteBundle() : ResponseInterface
    {
        $bundle = $this->loadBundle();
        $caller = ApiCaller::getFromRequest($this->m_request);

        if (!$caller->canChangeBundle($bundle))
        {
            $message = "You do not have permission to delete this certificate.";
            throw new ExceptionForbiddenRequest($message, ErrorCodeEnum::PERMISSION_DENIED);
        }

        $bundle->delete();
        $context = ['certificate_bundle_id' => (string) $bundle->getId(), 'by_token_id' => $caller->getTokenId()];
        SiteSpecific::getLogger()->info("Deleted the certificate bundle \"{$bundle->getName()}\".", $context);
        return SlimLib::createJsonResponse($this->m_response, ['message' => "Certificate bundle deleted."]);
    }


    /**
     * @throws ExceptionNotFound - if there's no bundle with the route's ID.
     */
    private function loadBundle() : CertificateBundleRecord
    {
        $table = CertificateBundleTable::getInstance();
        $errorCode = ErrorCodeEnum::NO_SUCH_CERTIFICATE_BUNDLE;
        return self::loadExisting($table, $this->getStringArg('id'), self::NO_SUCH_BUNDLE_MESSAGE, $errorCode);
    }


    /**
     * Read a PEM field exactly as it was sent, as the API has always stored them, without trimming it.
     * @param array<mixed> $body
     * @throws ExceptionInvalidRequest - if it isn't text.
     */
    private static function readPemField(array $body, string $name) : string
    {
        $value = $body[$name] ?? "";

        if (!is_string($value))
        {
            throw new ExceptionInvalidRequest("The {$name} field must be text.", ErrorCodeEnum::INVALID_FIELD);
        }

        return $value;
    }
}
