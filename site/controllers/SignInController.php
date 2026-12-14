<?php

/*
 * Signing in to the web interface, and out of it. Failed attempts are limited by address (see AddressThrottle).
 */

use Programster\Http\HttpCode;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

final class SignInController extends AbstractSlimController
{
    public static function registerRoutes(App $app) : void
    {
        $showSignIn = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleSignInPage();
        };

        $signIn = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleSignIn();
        };

        $signOut = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleSignOut();
        };

        $app->get('/sign-in', $showSignIn);
        $app->post('/sign-in', $signIn);
        $app->post('/sign-out', $signOut);
    }


    private function handleSignInPage() : ResponseInterface
    {
        $returnTo = self::readReturnPath($this->m_request->getQueryParams()['return'] ?? "/");

        if (AdminSession::isSignedIn($this->m_request))
        {
            $response = SlimLib::createRedirectResponse($this->m_response, $returnTo);
        }
        else
        {
            $response = $this->createSignInPageResponse($returnTo, "", HttpCode::OK);
        }

        return $response;
    }


    private function handleSignIn() : ResponseInterface
    {
        $body = $this->readBody();
        $returnTo = self::readReturnPath($body['return'] ?? "/");
        $username = is_string($body['username'] ?? null) ? $body['username'] : "";
        $password = is_string($body['password'] ?? null) ? $body['password'] : "";
        $ipAddress = ClientIpAddress::createUsingRequest($this->m_request);
        $throttle = AddressThrottle::create(ThrottledActionEnum::SIGN_IN);
        $now = time();
        $waitSeconds = $throttle->fetchWaitSeconds($ipAddress, $now);

        if ($waitSeconds > 0)
        {
            $wait = AddressThrottle::describeWait($waitSeconds);
            $message = "Too many failed attempts. Please try again in {$wait}.";
            $response = $this->createSignInPageResponse($returnTo, $message, HttpCode::TOO_MANY_REQUESTS);
        }
        else
        {
            try
            {
                $account = AdminAccountTable::getInstance()->loadUsingCredentials($username, $password);
                AdminSession::signIn($this->m_request, $account);
                $context = ['admin_id' => (string) $account->getId(), 'ip_address' => $ipAddress->toString()];
                SiteSpecific::getLogger()->info("{$account->getUsername()} signed in.", $context);
                $response = SlimLib::createRedirectResponse($this->m_response, $returnTo);
            }
            catch (ExceptionWrongCredentials)
            {
                $throttle->recordAttempt($ipAddress, $now);
                $context = ['username' => mb_substr($username, 0, 64), 'ip_address' => $ipAddress->toString()];
                SiteSpecific::getLogger()->notice("A sign-in failed.", $context);
                $message = "That username and password don't match an administrator.";
                $response = $this->createSignInPageResponse($returnTo, $message, HttpCode::UNAUTHORIZED);
            }
        }

        return $response;
    }


    private function handleSignOut() : ResponseInterface
    {
        AdminSession::signOut($this->m_request);
        return SlimLib::createRedirectResponse($this->m_response, "/sign-in");
    }


    private function createSignInPageResponse(string $returnTo, string $error, HttpCode $httpCode) : ResponseInterface
    {
        $hasAdmins = AdminAccountTable::getInstance()->hasAny();
        $canResetPasswords = SiteEmail::isSetUp();
        $signInPage = new ViewSignInPage($returnTo, $error, $hasAdmins, $canResetPasswords);
        $page = new ViewSignedOutShell($signInPage, "Sign in");
        return SlimLib::createHtmlResponse($this->m_response, $page, $httpCode);
    }


    /**
     * The page to go to after signing in, which must be a path on this site, so a link can't send someone who signs
     * in on to another site (an open redirect).
     */
    private static function readReturnPath(mixed $value) : string
    {
        $path = is_string($value) ? $value : "";

        $isLocalPath = (
               str_starts_with($path, "/")
            && !str_starts_with($path, "//")
            && !str_contains($path, "\\")
            && preg_match('/[\x00-\x1F\x7F]/', $path) !== 1
            && !str_starts_with($path, "/sign-")
            && !str_starts_with($path, "/forgot-password")
            && !str_starts_with($path, "/reset-password")
        );

        return $isLocalPath ? $path : "/";
    }
}
