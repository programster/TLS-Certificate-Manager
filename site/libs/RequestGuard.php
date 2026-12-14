<?php

/*
 * Checks that a form which changes something was sent from the site's own pages, rather than from another site the
 * user has open (cross-site request forgery). The session cookie is SameSite=Lax as well, but this also covers
 * browsers that don't support that, and forms that need no sign-in, such as signing in itself.
 */

use Psr\Http\Message\ServerRequestInterface;

final class RequestGuard
{
    /**
     * Check that a form was sent from the site's own pages. Browsers say where a request came from in the
     * Sec-Fetch-Site header, and older ones in the Origin header, which pages can't change.
     *
     * @throws ExceptionForbiddenRequest - if a browser says it came from another site.
     */
    public static function assertSameOriginForm(ServerRequestInterface $request) : void
    {
        $fetchSite = strtolower($request->getHeaderLine('Sec-Fetch-Site'));
        $origin = $request->getHeaderLine('Origin');
        $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
        $originPort = parse_url($origin, PHP_URL_PORT);
        $origin = $originHost . (is_int($originPort) ? ":{$originPort}" : "");

        # The Host header exactly as the browser sent it, port included. Slim's request rebuilds its Host header from
        # the URI without the port, which would never match an Origin on a port that isn't 80 or 443.
        $sentHost = $request->getServerParams()['HTTP_HOST'] ?? "";
        $host = is_string($sentHost) ? strtolower($sentHost) : "";

        $isCrossSite = (
               ($fetchSite !== "" && $fetchSite !== 'same-origin')
            || ($fetchSite === "" && $origin !== "" && $origin !== $host)
        );

        if ($isCrossSite)
        {
            $message = "This form was sent from another site, so it was refused.";
            throw new ExceptionForbiddenRequest($message, ErrorCodeEnum::CROSS_SITE_REQUEST);
        }
    }
}
