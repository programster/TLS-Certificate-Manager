<?php

/*
 * An auth token as the list of tokens shows it: the token, and how many certificate bundles it has been assigned.
 */

final readonly class TokenOverview
{
    private AuthTokenRecord $m_token;
    private int $m_numBundles;


    public function __construct(AuthTokenRecord $token, int $numBundles)
    {
        $this->m_token = $token;
        $this->m_numBundles = $numBundles;
    }


    # Accessors
    public function getToken() : AuthTokenRecord { return $this->m_token; }
    public function getNumBundles() : int { return $this->m_numBundles; }
}
