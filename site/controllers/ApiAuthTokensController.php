<?php

/*
 * The API's endpoints for auth tokens, which only admin tokens may use:
 *
 * - GET /api/auth-tokens lists the tokens, with the certificate bundles each has been assigned.
 * - POST /api/auth-tokens creates one, from its name, level and description, and returns its secret, which is never
 *   available again.
 * - DELETE /api/auth-tokens/{id} revokes one.
 */

use Programster\Http\HttpCode;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

final class ApiAuthTokensController extends AbstractSlimController
{
    public static function registerRoutes(App $app) : void
    {
        $adminOnly = new MiddlewareTokenAuth(ApiAccessEnum::ADMIN_TOKEN);

        $listTokens = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleListTokens();
        };

        $createToken = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleCreateToken();
        };

        $revokeToken = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleRevokeToken();
        };

        $app->get('/api/auth-tokens', $listTokens)->add($adminOnly);
        $app->post('/api/auth-tokens', $createToken)->add($adminOnly);
        $app->delete('/api/auth-tokens/{id:' . self::UUID_PATTERN . '}', $revokeToken)->add($adminOnly);
    }


    private function handleListTokens() : ResponseInterface
    {
        $responseData = [];

        foreach (AuthTokenTable::getInstance()->loadAllByName() as $token)
        {
            $bundles = CertificateBundleTable::getInstance()->loadAssignedToToken((string) $token->getId());
            $serializedBundles = [];

            foreach ($bundles as $bundle)
            {
                $serializedBundles[] = ['id' => (string) $bundle->getId(), 'name' => $bundle->getName()];
            }

            $responseData[] = array_merge($token->toPublicArray(), ['certificates' => $serializedBundles]);
        }

        return SlimLib::createJsonResponse($this->m_response, $responseData);
    }


    /**
     * @throws ExceptionInvalidRequest - if a field is missing or invalid.
     * @throws ExceptionConflict - if another token already has the name.
     */
    private function handleCreateToken() : ResponseInterface
    {
        $body = $this->readBody();
        self::readRequiredFields($body, 'name', 'level', 'description');
        $level = self::readLevel($body['level']);

        $newToken = AuthTokenRecord::createWithNewSecret(
            self::readTextField($body, 'name'),
            self::readTextField($body, 'description'),
            $level
        );

        $token = $newToken->getToken();
        $responseData = array_merge($token->toPublicArray(), ['token' => $newToken->getSecret()]);
        $caller = ApiCaller::getFromRequest($this->m_request);
        $context = ['token_id' => (string) $token->getId(), 'by_token_id' => $caller->getTokenId()];
        SiteSpecific::getLogger()->info("Created the auth token \"{$token->getName()}\" through the API.", $context);
        return SlimLib::createJsonResponse($this->m_response, $responseData, HttpCode::CREATED);
    }


    /**
     * @throws ExceptionNotFound - if there's no such token.
     */
    private function handleRevokeToken() : ResponseInterface
    {
        $message = "An auth token with that ID does not exist.";
        $table = AuthTokenTable::getInstance();
        $token = self::loadExisting($table, $this->getStringArg('id'), $message, ErrorCodeEnum::NO_SUCH_AUTH_TOKEN);
        $token->delete();
        $caller = ApiCaller::getFromRequest($this->m_request);
        $context = ['token_id' => (string) $token->getId(), 'by_token_id' => $caller->getTokenId()];
        SiteSpecific::getLogger()->info("Revoked the auth token \"{$token->getName()}\" through the API.", $context);
        return SlimLib::createJsonResponse($this->m_response, ['message' => "Auth token deleted."]);
    }


    /**
     * Read a token's level, which is sent as its number, e.g. 1 for a reader, or as a string of the number.
     * @throws ExceptionInvalidRequest - if it isn't one of the levels.
     */
    private static function readLevel(mixed $value) : AuthTokenLevel
    {
        $isNumber = (is_int($value) || (is_string($value) && ctype_digit($value)));
        $level = $isNumber ? AuthTokenLevel::tryFrom((int) $value) : null;

        if ($level === null)
        {
            $validLevels = implode(", ", array_column(AuthTokenLevel::cases(), "value"));
            $message = json_encode($value) . " is not a valid auth token level. It must be one of {$validLevels}.";
            throw new ExceptionInvalidRequest($message, ErrorCodeEnum::INVALID_FIELD);
        }

        return $level;
    }
}
