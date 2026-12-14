<?php

/*
 * Checks the auth token an API request was sent with, in HTTP basic auth: the token's ID as the username, and its
 * secret as the password, exactly as it was given out. A token's secret starts with its level (see TokenSecretLib),
 * unless it was made before they did, when the API gave it out base64-encoded, and only the decoded secret was
 * hashed. The admin token set in the environment has its secret checked as it is (see EnvironmentAdminToken).
 *
 * A token ID that doesn't exist still has a secret checked against it, so the check takes as long either way, and how
 * long it takes can't reveal which token IDs exist.
 */

use Programster\PgsqlObjects\Exceptions\ExceptionInvalidId;
use Programster\PgsqlObjects\Exceptions\ExceptionNoSuchIdException;
use Psr\Http\Message\ServerRequestInterface;

final class ApiTokenAuthenticator
{
    /**
     * Check a request's auth token, and record when a token in the database was last used.
     * @throws ExceptionAuthenticationFailed - if it has no token, or the token's ID or secret is wrong.
     */
    public static function authenticate(ServerRequestInterface $request) : ApiCaller
    {
        [$tokenId, $secret] = self::readCredentials($request);
        $environmentToken = SiteSpecific::getConfig()->getAdminToken();

        if ($environmentToken->hasId($tokenId))
        {
            if (!$environmentToken->isSecretCorrect($secret))
            {
                throw new ExceptionAuthenticationFailed();
            }

            $caller = ApiCaller::createForEnvironmentToken($environmentToken);
        }
        else
        {
            $caller = ApiCaller::createForAuthToken(self::authenticateDatabaseToken($tokenId, $secret));
        }

        return $caller;
    }


    /**
     * @throws ExceptionAuthenticationFailed - if there's no token with that ID, or the secret is wrong.
     */
    private static function authenticateDatabaseToken(string $tokenId, string $sentSecret) : AuthTokenRecord
    {
        $table = AuthTokenTable::getInstance();

        try
        {
            $token = $table->load($tokenId);
            $hash = $token->getTokenHash();
        }
        catch (ExceptionNoSuchIdException | ExceptionInvalidId)
        {
            $token = null;
            $hash = self::getDummyHash();
        }

        if (TokenSecretLib::isLevelledSecret($sentSecret))
        {
            $secret = $sentSecret;
        }
        else
        {
            $decoded = base64_decode($sentSecret, true);
            $secret = ($decoded === false) ? "" : $decoded;
        }

        $isSecretCorrect = password_verify($secret, $hash);

        if ($token === null || !$isSecretCorrect)
        {
            throw new ExceptionAuthenticationFailed();
        }

        $table->recordUse((string) $token->getId(), time());
        return $token;
    }


    /**
     * Read the token's ID and secret from the request's basic auth.
     * @return array{0: string, 1: string} - the ID, and the secret as it was sent.
     * @throws ExceptionAuthenticationFailed - if the request has no basic auth.
     */
    private static function readCredentials(ServerRequestInterface $request) : array
    {
        $serverParams = $request->getServerParams();
        $username = $serverParams['PHP_AUTH_USER'] ?? null;
        $password = $serverParams['PHP_AUTH_PW'] ?? null;

        # Where PHP wasn't given the basic auth itself (e.g. behind some proxies), it's read from the header.
        if (!is_string($username) || !is_string($password))
        {
            $header = $request->getHeaderLine('Authorization');
            $decoded = str_starts_with($header, 'Basic ') ? base64_decode(substr($header, 6), true) : false;
            $parts = is_string($decoded) ? explode(":", $decoded, 2) : [];
            $username = $parts[0] ?? null;
            $password = $parts[1] ?? null;
        }

        if (!is_string($username) || !is_string($password) || $username === "")
        {
            throw new ExceptionAuthenticationFailed();
        }

        return [$username, $password];
    }


    /**
     * A hash of a random secret, which no attempt will match, for checking a token ID that doesn't exist.
     */
    private static function getDummyHash() : string
    {
        /** @var string|null $hash */
        static $hash = null;

        if ($hash === null)
        {
            $hash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        }

        return $hash;
    }
}
