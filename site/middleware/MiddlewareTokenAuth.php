<?php

/*
 * Requires an API request to have a valid auth token (see ApiTokenAuthenticator), and, for endpoints that only admin
 * tokens may use, an admin one. The token is passed on to the controller in the request (see ApiCaller), so it's only
 * checked once.
 */

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class MiddlewareTokenAuth implements MiddlewareInterface
{
    private ApiAccessEnum $m_access;


    /**
     * @param ApiAccessEnum $access - which tokens may call the endpoint.
     */
    public function __construct(ApiAccessEnum $access)
    {
        $this->m_access = $access;
    }


    /**
     * @throws ExceptionAuthenticationFailed - if the request has no valid token.
     * @throws ExceptionForbiddenRequest - if the endpoint needs an admin token, and it isn't one.
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler) : ResponseInterface
    {
        $caller = ApiTokenAuthenticator::authenticate($request);

        if ($this->m_access === ApiAccessEnum::ADMIN_TOKEN && $caller->getLevel() !== AuthTokenLevel::ADMIN)
        {
            $message = "You need to be an admin to perform this action.";
            throw new ExceptionForbiddenRequest($message, ErrorCodeEnum::PERMISSION_DENIED);
        }

        return $handler->handle($caller->addToRequest($request));
    }
}
