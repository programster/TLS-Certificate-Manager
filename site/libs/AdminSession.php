<?php

/*
 * Which administrator the browser making a request is signed in as, kept in a PHP session. Its cookie can't be read by
 * scripts, is only sent with requests from the site's own pages and links to it (SameSite=Lax), and only over HTTPS
 * when the site is reached over HTTPS. Signing in gives the browser a new session ID, so one planted beforehand is
 * useless.
 *
 * A session ends after IDLE_TIMEOUT_SECONDS without a request, or MAX_AGE_SECONDS after signing in, whichever is first.
 * Sessions are kept in SAVE_PATH, a folder only the web server can read, rather than Debian's, whose cron job would
 * delete them after php.ini's 24 minutes. PHP deletes the old ones itself instead.
 *
 * It also carries a message from a form to the page it goes on to, e.g. "Revoked the token", shown once.
 */

use Psr\Http\Message\ServerRequestInterface;

final class AdminSession
{
    # Where the sessions are kept (see the Dockerfile, which creates it).
    public const string SAVE_PATH = "/var/lib/php/tls-certificate-manager-sessions";

    # The name of the session's cookie.
    private const string COOKIE_NAME = 'tls_certificate_manager_session';

    # How long a session lasts without a request, and at most.
    private const int IDLE_TIMEOUT_SECONDS = 2 * 3600;
    private const int MAX_AGE_SECONDS = 12 * 3600;

    private static bool $s_isStarted = false;


    /**
     * Whether the request's browser is signed in. A session that has expired is ended. A signed-in one is kept alive.
     */
    public static function isSignedIn(ServerRequestInterface $request) : bool
    {
        # A browser without a session cookie isn't signed in, and isn't given a session (and a file on the server)
        # just for looking: only signing in starts one.
        if (array_key_exists(self::COOKIE_NAME, $request->getCookieParams()))
        {
            self::start($request);
        }

        $now = time();
        $adminId = $_SESSION['admin_id'] ?? null;
        $signedInAt = $_SESSION['signed_in_at'] ?? null;
        $lastSeenAt = $_SESSION['last_seen_at'] ?? null;

        $isSignedIn = (
               is_string($adminId)
            && is_int($signedInAt)
            && is_int($lastSeenAt)
            && $now - $signedInAt < self::MAX_AGE_SECONDS
            && $now - $lastSeenAt < self::IDLE_TIMEOUT_SECONDS
        );

        if ($isSignedIn)
        {
            $_SESSION['last_seen_at'] = $now;
        }
        elseif (is_string($adminId))
        {
            self::signOut($request);
        }

        return $isSignedIn;
    }


    /**
     * The ID of the administrator the request's browser is signed in as.
     * @throws LogicException - if it isn't signed in, which isSignedIn() should have been asked first.
     */
    public static function getAdminId(ServerRequestInterface $request) : string
    {
        $isSignedIn = self::isSignedIn($request);
        $adminId = $_SESSION['admin_id'] ?? null;

        if (!$isSignedIn || !is_string($adminId))
        {
            throw new LogicException("The browser isn't signed in, so it has no administrator.");
        }

        return $adminId;
    }


    /**
     * When the request's browser signed in, as a Unix timestamp.
     * @throws LogicException - if it isn't signed in, which isSignedIn() should have been asked first.
     */
    public static function getSignedInAt(ServerRequestInterface $request) : int
    {
        $isSignedIn = self::isSignedIn($request);
        $signedInAt = $_SESSION['signed_in_at'] ?? null;

        if (!$isSignedIn || !is_int($signedInAt))
        {
            throw new LogicException("The browser isn't signed in, so it has no sign-in time.");
        }

        return $signedInAt;
    }


    /**
     * Sign the request's browser in as an administrator, under a new session ID.
     * @throws RuntimeException - if the session's ID can't be changed.
     */
    public static function signIn(ServerRequestInterface $request, AdminAccountRecord $account) : void
    {
        self::start($request);

        if (!session_regenerate_id(true))
        {
            throw new RuntimeException("Couldn't give the session a new ID.");
        }

        $_SESSION['admin_id'] = (string) $account->getId();
        $_SESSION['signed_in_at'] = time();
        $_SESSION['last_seen_at'] = time();
    }


    /**
     * Sign the request's browser out, ending its session.
     */
    public static function signOut(ServerRequestInterface $request) : void
    {
        self::start($request);
        $_SESSION = [];
        session_destroy();
        self::$s_isStarted = false;
        $cookieParams = session_get_cookie_params();

        $cookieOptions = [
            'expires' => time() - 3600,
            'path' => $cookieParams['path'],
            'secure' => $cookieParams['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ];

        setcookie(self::COOKIE_NAME, '', $cookieOptions);
    }


    /**
     * Keep a message to show on the next page the signed-in browser loads, e.g. after a form redirects to it.
     */
    public static function setFlash(ServerRequestInterface $request, FlashMessage $message) : void
    {
        self::start($request);
        $_SESSION['flash'] = ['tone' => $message->getTone()->value, 'text' => $message->getText()];
    }


    /**
     * Take the message kept by setFlash(), so it's only shown once.
     * @return FlashMessageCollection - the message, or an empty collection if there isn't one.
     */
    public static function takeFlash(ServerRequestInterface $request) : FlashMessageCollection
    {
        $messages = [];

        if (self::isSignedIn($request))
        {
            $flash = $_SESSION['flash'] ?? null;
            unset($_SESSION['flash']);
            $flash = is_array($flash) ? $flash : [];
            $toneValue = $flash['tone'] ?? null;
            $tone = is_string($toneValue) ? FlashToneEnum::tryFrom($toneValue) : null;

            if ($tone !== null && is_string($flash['text'] ?? null))
            {
                $messages[] = new FlashMessage($tone, $flash['text']);
            }
        }

        return new FlashMessageCollection(...$messages);
    }


    /**
     * Start the session, with a cookie that's as hard to misuse as possible, once per request.
     * @throws RuntimeException - if it can't be started.
     */
    private static function start(ServerRequestInterface $request) : void
    {
        if (!self::$s_isStarted)
        {
            # A reverse proxy that ends HTTPS says so in X-Forwarded-Proto. Believing a false one could only make the
            # cookie stricter.
            $isHttps = (
                   $request->getUri()->getScheme() === 'https'
                || strtolower($request->getHeaderLine('X-Forwarded-Proto')) === 'https'
            );

            ini_set('session.save_path', self::SAVE_PATH);
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.gc_maxlifetime', (string) self::IDLE_TIMEOUT_SECONDS);
            ini_set('session.gc_probability', '1');
            ini_set('session.gc_divisor', '100');
            session_name(self::COOKIE_NAME);

            $cookieParams = [
                'lifetime' => 0,
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ];

            session_set_cookie_params($cookieParams);

            if (!session_start())
            {
                throw new RuntimeException("Couldn't start the session.");
            }

            self::$s_isStarted = true;
        }
    }
}
