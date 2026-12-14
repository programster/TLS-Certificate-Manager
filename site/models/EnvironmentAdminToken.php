<?php

/*
 * The admin auth token set in the environment (ADMIN_AUTH_TOKEN_ID and ADMIN_AUTH_TOKEN_HASH), which works without
 * being in the database, so there's always a way in to the API, e.g. to create the first tokens. It can only be
 * changed in the .env file, not revoked in the web interface.
 *
 * Unlike the tokens in the database, whose secret is sent base64-encoded, its secret is sent as it is, and checked
 * against the hash of it. That's how it has always worked, so clients that use it keep working.
 */

final readonly class EnvironmentAdminToken
{
    private string $m_id;
    private string $m_secretHash;


    /**
     * @param string $id - the token's ID, a UUID.
     * @param string $secretHash - the hash of its secret, from PHP's password_hash().
     * @throws RuntimeException - if the ID isn't a UUID, or the hash isn't one password_hash() made.
     */
    public function __construct(string $id, string $secretHash)
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $id) !== 1)
        {
            $message = "ADMIN_AUTH_TOKEN_ID must be a UUID, such as 9e115392-961c-4d1e-929f-f11cf5f69dd4.";
            throw new RuntimeException($message);
        }

        if (password_get_info($secretHash)['algo'] === null)
        {
            $message =
                "ADMIN_AUTH_TOKEN_HASH must be the base64 of a hash from PHP's password_hash() (see .env.example).";

            throw new RuntimeException($message);
        }

        $this->m_id = strtolower($id);
        $this->m_secretHash = $secretHash;
    }


    /**
     * Whether a token ID is this token's, ignoring case, as UUIDs can be written in either.
     */
    public function hasId(string $id) : bool
    {
        return hash_equals($this->m_id, strtolower($id));
    }


    /**
     * Whether a secret is this token's.
     */
    public function isSecretCorrect(string $secret) : bool
    {
        return password_verify($secret, $this->m_secretHash);
    }


    # Accessors
    public function getId() : string { return $this->m_id; }
}
