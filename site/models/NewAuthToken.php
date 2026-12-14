<?php

/*
 * An auth token that has just been created, with its secret, which is never available again, as only its hash is
 * stored. The secret is exactly what clients send (see TokenSecretLib).
 */

final readonly class NewAuthToken
{
    private AuthTokenRecord $m_token;
    private string $m_secret;


    public function __construct(AuthTokenRecord $token, string $secret)
    {
        $this->m_token = $token;
        $this->m_secret = $secret;
    }


    # Accessors
    public function getToken() : AuthTokenRecord { return $this->m_token; }
    public function getSecret() : string { return $this->m_secret; }
}
