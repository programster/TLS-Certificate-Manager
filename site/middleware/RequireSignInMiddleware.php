<?php

/*
 * Requires an administrator to be signed in for every page and form of the web interface, other than signing in
 * itself, and resetting a forgotten password. The API (/api/...) is left alone, as it uses auth tokens instead (see
 * MiddlewareTokenAuth). A browser that isn't signed in is sent to the sign-in page, which brings it back afterwards.
 * For a signed-in browser, it loads the administrator, and passes them on in the request (see SignedInAdmin), so a
 * deleted administrator's session ends at once, as does one that signed in before their password last changed.
 */

use Programster\PgsqlObjects\Exceptions\ExceptionNoSuchIdException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final readonly class RequireSignInMiddleware implements MiddlewareInterface
{
    # The paths that work without signing in: exactly these, or anything under them.
    private const array OPEN_PATHS = ['/sign-in', '/forgot-password', '/reset-password', '/api'];

    private ResponseFactoryInterface $m_responseFactory;


    public function __construct(ResponseFactoryInterface $responseFactory)
    {
        $this->m_responseFactory = $responseFactory;
    }


    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler) : ResponseInterface
    {
        $path = $request->getUri()->getPath();
        $isOpen = false;

        foreach (self::OPEN_PATHS as $openPath)
        {
            $isOpen = ($isOpen || $path === $openPath || str_starts_with($path, "{$openPath}/"));
        }

        if ($isOpen)
        {
            $response = $handler->handle($request);
        }
        elseif (AdminSession::isSignedIn($request))
        {
            try
            {
                $account = AdminAccountTable::getInstance()->load(AdminSession::getAdminId($request));

                if (AdminSession::getSignedInAt($request) < $account->getPasswordChangedAt())
                {
                    AdminSession::signOut($request);
                    $response = $this->createSignInRedirect($request);
                }
                else
                {
                    $response = $handler->handle(SignedInAdmin::addToRequest($request, $account));
                }
            }
            catch (ExceptionNoSuchIdException)
            {
                AdminSession::signOut($request);
                $response = $this->createSignInRedirect($request);
            }
        }
        else
        {
            $response = $this->createSignInRedirect($request);
        }

        return $response;
    }


    private function createSignInRedirect(ServerRequestInterface $request) : ResponseInterface
    {
        # Only a page that was being looked at is returned to afterwards, not one that was being sent a form.
        $query = $request->getUri()->getQuery();
        $returnTo = $request->getUri()->getPath() . (($query === "") ? "" : "?{$query}");
        $location = ($request->getMethod() === 'GET') ? "/sign-in?return=" . rawurlencode($returnTo) : "/sign-in";
        return SlimLib::createRedirectResponse($this->m_responseFactory->createResponse(), $location);
    }
}
