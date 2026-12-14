<?php

/*
 * Passes the signed-in administrator from RequireSignInMiddleware to the controllers, in a request attribute, so a
 * controller can get them without loading them again.
 */

use Psr\Http\Message\ServerRequestInterface;

final class SignedInAdmin
{
    private const string ATTRIBUTE_NAME = 'tls_certificate_manager.signed_in_admin';


    /**
     * Get a copy of the request, carrying the signed-in administrator.
     */
    public static function addToRequest(
        ServerRequestInterface $request,
        AdminAccountRecord $account
    ) : ServerRequestInterface
    {
        return $request->withAttribute(self::ATTRIBUTE_NAME, $account);
    }


    /**
     * Get the signed-in administrator from a request.
     *
     * @throws LogicException - if the request has none, e.g. because its route is open to anyone (see
     * RequireSignInMiddleware), so it should never be asked for one.
     */
    public static function getFromRequest(ServerRequestInterface $request) : AdminAccountRecord
    {
        $account = $request->getAttribute(self::ATTRIBUTE_NAME);

        if (!($account instanceof AdminAccountRecord))
        {
            throw new LogicException("The request has no signed-in administrator. Is its route open to anyone?");
        }

        return $account;
    }
}
