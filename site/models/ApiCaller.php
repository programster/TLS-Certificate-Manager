<?php

/*
 * The auth token an API request was authenticated with (see ApiTokenAuthenticator), and what it may do. It's passed
 * from MiddlewareTokenAuth to the controllers in a request attribute, so a request is only authenticated once.
 */

use Psr\Http\Message\ServerRequestInterface;

final readonly class ApiCaller
{
    private const string ATTRIBUTE_NAME = 'tls_certificate_manager.api_caller';

    private string $m_tokenId;
    private AuthTokenLevel $m_level;
    private bool $m_isEnvironmentToken;


    /**
     * @param string $tokenId - the token's ID.
     *
     * @param AuthTokenLevel $level - what the token may do.
     *
     * @param bool $isEnvironmentToken - whether it's the admin token set in the environment, which isn't in the
     * database.
     */
    private function __construct(string $tokenId, AuthTokenLevel $level, bool $isEnvironmentToken)
    {
        $this->m_tokenId = $tokenId;
        $this->m_level = $level;
        $this->m_isEnvironmentToken = $isEnvironmentToken;
    }


    public static function createForEnvironmentToken(EnvironmentAdminToken $token) : self
    {
        return new self($token->getId(), AuthTokenLevel::ADMIN, true);
    }


    public static function createForAuthToken(AuthTokenRecord $token) : self
    {
        return new self((string) $token->getId(), $token->getLevel(), false);
    }


    /**
     * Get the caller from a request that MiddlewareTokenAuth has authenticated.
     *
     * @throws LogicException - if the request has none, as its route has no MiddlewareTokenAuth, which every API route
     * must have.
     */
    public static function getFromRequest(ServerRequestInterface $request) : self
    {
        $caller = $request->getAttribute(self::ATTRIBUTE_NAME);

        if (!($caller instanceof self))
        {
            throw new LogicException("The request has no API caller. Is its route missing MiddlewareTokenAuth?");
        }

        return $caller;
    }


    /**
     * Get a copy of the request, carrying this caller.
     */
    public function addToRequest(ServerRequestInterface $request) : ServerRequestInterface
    {
        return $request->withAttribute(self::ATTRIBUTE_NAME, $this);
    }


    /**
     * Whether the caller may create certificate bundles: admin and certificate creator tokens may.
     */
    public function canCreateBundles() : bool
    {
        return ($this->m_level === AuthTokenLevel::ADMIN || $this->m_level === AuthTokenLevel::CERTIFICATE_CREATOR);
    }


    /**
     * Whether the caller may read a bundle, private key and all: admin and full read tokens may read any, and the
     * others only the ones they've been assigned. It queries the database for those.
     */
    public function canReadBundle(CertificateBundleRecord $bundle) : bool
    {
        return (
               $this->m_level === AuthTokenLevel::ADMIN
            || $this->m_level === AuthTokenLevel::FULL_READ
            || $this->isAssigned($bundle)
        );
    }


    /**
     * Whether the caller may update or delete a bundle: admin tokens may change any, and certificate creator tokens
     * only the ones they've been assigned. It queries the database for those.
     */
    public function canChangeBundle(CertificateBundleRecord $bundle) : bool
    {
        return (
               $this->m_level === AuthTokenLevel::ADMIN
            || ($this->m_level === AuthTokenLevel::CERTIFICATE_CREATOR && $this->isAssigned($bundle))
        );
    }


    private function isAssigned(CertificateBundleRecord $bundle) : bool
    {
        $assignments = AuthTokenAssignmentTable::getInstance();
        return (!$this->m_isEnvironmentToken && $assignments->isAssigned($this->m_tokenId, (string) $bundle->getId()));
    }


    # Accessors
    public function getTokenId() : string { return $this->m_tokenId; }
    public function getLevel() : AuthTokenLevel { return $this->m_level; }
    public function isEnvironmentToken() : bool { return $this->m_isEnvironmentToken; }
}
