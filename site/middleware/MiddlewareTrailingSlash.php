<?php

/*
 * Treats a path with a trailing slash as the same path without it, e.g. "/api/certs/" as "/api/certs": a page load is
 * redirected to it, and any other request is handled as if it had been sent to it.
 */

use Programster\Http\HttpCode;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class MiddlewareTrailingSlash implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler) : ResponseInterface
    {
        $uri = $request->getUri();
        $path = $uri->getPath();

        if ($path !== '/' && str_ends_with($path, '/'))
        {
            $trimmedPath = rtrim($path, '/');
            $uri = $uri->withPath(($trimmedPath === "") ? "/" : $trimmedPath);

            if ($request->getMethod() === 'GET')
            {
                $redirect = (new Slim\Psr7\Response())->withHeader('Location', (string) $uri);
                $response = $redirect->withStatus(HttpCode::TEMPORARY_REDIRECT->value);
            }
            else
            {
                $response = $handler->handle($request->withUri($uri));
            }
        }
        else
        {
            $response = $handler->handle($request);
        }

        return $response;
    }
}
