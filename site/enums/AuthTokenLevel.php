<?php

/*
 * What an auth token may do with the API. Its value is stored in the auth_token table's "level" column, and sent and
 * received by the API (and the SDK) as that number, so the values must never change.
 */

enum AuthTokenLevel : int
{
    # Can only read the certificate bundles it's been assigned.
    case NORMAL = 1;

    # Can create certificate bundles, and read, update and delete the ones it's been assigned (including the ones it
    # created, which it's assigned automatically).
    case CERTIFICATE_CREATOR = 2;

    # Can read every certificate bundle, but not change anything.
    case FULL_READ = 3;

    # Can do anything, including managing the auth tokens.
    case ADMIN = 4;


    /**
     * Whether the level only gives access to the certificate bundles a token has been assigned. Only these levels can
     * be assigned bundles, as the others can already read every bundle.
     */
    public function isLimitedToAssignments() : bool
    {
        return ($this === self::NORMAL || $this === self::CERTIFICATE_CREATOR);
    }


    /**
     * What a token's secret starts with, so anyone looking at one can tell its level (see TokenSecretLib). Never
     * change these, or the tokens already given out would stop working.
     */
    public function getSecretPrefix() : string
    {
        return match ($this) {
            self::NORMAL => "reader_",
            self::CERTIFICATE_CREATOR => "creator_",
            self::FULL_READ => "fullreader_",
            self::ADMIN => "admin_",
        };
    }


    /**
     * The level's name, for the web interface.
     */
    public function getLabel() : string
    {
        return match ($this) {
            self::NORMAL => "Reader",
            self::CERTIFICATE_CREATOR => "Certificate creator",
            self::FULL_READ => "Full reader",
            self::ADMIN => "Admin",
        };
    }


    /**
     * What a token of this level can do, in a sentence, for the web interface.
     */
    public function getDescription() : string
    {
        $creator = "Can create bundles, and read, update and delete the ones it's assigned, e.g. for a renewal tool.";

        return match ($this) {
            self::NORMAL => "Can only read the certificate bundles it's assigned, e.g. for a service that uses them.",
            self::CERTIFICATE_CREATOR => $creator,
            self::FULL_READ => "Can read every certificate bundle, but not change anything.",
            self::ADMIN => "Can do anything through the API, including creating and revoking tokens.",
        };
    }
}
