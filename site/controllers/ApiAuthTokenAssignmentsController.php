<?php

/*
 * The API's endpoints for assigning certificate bundles to auth tokens, which only admin tokens may use:
 *
 * - GET /api/auth-token-assignments lists every assignment.
 * - POST /api/auth-token-assignments assigns a bundle to a token, from their IDs.
 * - DELETE /api/auth-token-assignments/{id} removes an assignment.
 */

use Programster\Http\HttpCode;
use Programster\PgsqlObjects\CacheMode;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

final class ApiAuthTokenAssignmentsController extends AbstractSlimController
{
    public static function registerRoutes(App $app) : void
    {
        $adminOnly = new MiddlewareTokenAuth(ApiAccessEnum::ADMIN_TOKEN);

        $listAssignments = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleListAssignments();
        };

        $createAssignment = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleCreateAssignment();
        };

        $deleteAssignment = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleDeleteAssignment();
        };

        $assignmentPath = '/api/auth-token-assignments/{id:' . self::UUID_PATTERN . '}';
        $app->get('/api/auth-token-assignments', $listAssignments)->add($adminOnly);
        $app->post('/api/auth-token-assignments', $createAssignment)->add($adminOnly);
        $app->delete($assignmentPath, $deleteAssignment)->add($adminOnly);
    }


    private function handleListAssignments() : ResponseInterface
    {
        $responseData = [];

        foreach (AuthTokenAssignmentTable::getInstance()->loadAll(CacheMode::IGNORE_CACHE) as $assignment)
        {
            $responseData[] = [
                'id' => (string) $assignment->getId(),
                'certificate_bundle_id' => $assignment->getCertificateBundleId(),
                'auth_token_id' => $assignment->getAuthTokenId(),
            ];
        }

        return SlimLib::createJsonResponse($this->m_response, $responseData);
    }


    /**
     * @throws ExceptionInvalidRequest - if a field is missing, or the token can already use every bundle.
     * @throws ExceptionNotFound - if there's no such token or bundle.
     * @throws ExceptionConflict - if the token has already been assigned the bundle.
     */
    private function handleCreateAssignment() : ResponseInterface
    {
        $body = $this->readBody();
        self::readRequiredFields($body, 'auth_token_id', 'certificate_bundle_id');

        $token = self::loadExisting(
            AuthTokenTable::getInstance(),
            self::readTextField($body, 'auth_token_id'),
            "That auth token does not exist.",
            ErrorCodeEnum::NO_SUCH_AUTH_TOKEN
        );

        $bundle = self::loadExisting(
            CertificateBundleTable::getInstance(),
            self::readTextField($body, 'certificate_bundle_id'),
            "That certificate bundle does not exist.",
            ErrorCodeEnum::NO_SUCH_CERTIFICATE_BUNDLE
        );

        AuthTokenAssignmentRecord::createAssignment($token, $bundle);

        $context = [
            'token_id' => (string) $token->getId(),
            'certificate_bundle_id' => (string) $bundle->getId(),
            'by_token_id' => ApiCaller::getFromRequest($this->m_request)->getTokenId(),
        ];

        $names = "the certificate bundle \"{$bundle->getName()}\" to the auth token \"{$token->getName()}\"";
        SiteSpecific::getLogger()->info("Assigned {$names} through the API.", $context);
        $responseData = ['message' => "Auth token assignment created."];
        return SlimLib::createJsonResponse($this->m_response, $responseData, HttpCode::CREATED);
    }


    /**
     * @throws ExceptionNotFound - if there's no such assignment.
     */
    private function handleDeleteAssignment() : ResponseInterface
    {
        $assignment = self::loadExisting(
            AuthTokenAssignmentTable::getInstance(),
            $this->getStringArg('id'),
            "An auth token assignment with that ID does not exist.",
            ErrorCodeEnum::NO_SUCH_ASSIGNMENT
        );

        $assignment->delete();

        $context = [
            'token_id' => $assignment->getAuthTokenId(),
            'certificate_bundle_id' => $assignment->getCertificateBundleId(),
            'by_token_id' => ApiCaller::getFromRequest($this->m_request)->getTokenId(),
        ];

        SiteSpecific::getLogger()->info("Removed an auth token assignment through the API.", $context);
        return SlimLib::createJsonResponse($this->m_response, ['message' => "Auth token assignment deleted."]);
    }
}
