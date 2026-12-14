<?php

/*
 * Refuses every form sent to the web interface from another site (see RequestGuard), before anything else looks at
 * it, so no form can be left unprotected by forgetting to check it. The API (/api/...) is left alone, as it's called by
 * services with auth tokens, rather than by browsers with a session.
 */

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class SameOriginFormMiddleware implements MiddlewareInterface
{
    # The methods that only read, which every link and page load uses.
    private const array SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];


    /**
     * @throws ExceptionForbiddenRequest - if a form was sent from another site.
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler) : ResponseInterface
    {
        $isApi = str_starts_with($request->getUri()->getPath(), '/api/');

        if (!$isApi && !in_array($request->getMethod(), self::SAFE_METHODS, true))
        {
            RequestGuard::assertSameOriginForm($request);
        }

        return $handler->handle($request);
    }
}
