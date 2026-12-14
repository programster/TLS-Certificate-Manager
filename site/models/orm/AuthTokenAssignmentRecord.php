<?php

/*
 * One assignment of a certificate bundle to an auth token, which lets the token use it.
 */

use Programster\PgsqlObjects\AbstractRecord;
use Programster\PgsqlObjects\TableInterface;

final class AuthTokenAssignmentRecord extends AbstractRecord
{
    private string $m_authTokenId;
    private string $m_certificateBundleId;


    /**
     * Assign a bundle to a token, and save it.
     *
     * @throws ExceptionInvalidRequest - if the token is an admin or full read one, which can already use every bundle.
     * @throws ExceptionConflict - if the token has already been assigned the bundle.
     */
    public static function createAssignment(AuthTokenRecord $token, CertificateBundleRecord $bundle) : self
    {
        if (!$token->getLevel()->isLimitedToAssignments())
        {
            $message = "The {$token->getLevel()->getLabel()} token \"{$token->getName()}\" can already use every "
                . "certificate bundle, so it can't be assigned one.";

            throw new ExceptionInvalidRequest($message, ErrorCodeEnum::CANNOT_BE_ASSIGNED);
        }

        if (AuthTokenAssignmentTable::getInstance()->isAssigned((string) $token->getId(), (string) $bundle->getId()))
        {
            $message = "The token has already been assigned that certificate bundle.";
            throw new ExceptionConflict($message, ErrorCodeEnum::ALREADY_ASSIGNED);
        }

        $assignment = self::createFromArray([
            'auth_token_id' => (string) $token->getId(),
            'certificate_bundle_id' => (string) $bundle->getId(),
        ]);

        $assignment->save();
        return $assignment;
    }


    public function getTableHandler() : TableInterface
    {
        return AuthTokenAssignmentTable::getInstance();
    }


    protected function getAccessorFunctions() : array
    {
        return [
            'auth_token_id' => function () : string { return $this->m_authTokenId; },
            'certificate_bundle_id' => function () : string { return $this->m_certificateBundleId; },
        ];
    }


    protected function getSetFunctions() : array
    {
        return [
            'auth_token_id' => function (string $x) : void { $this->m_authTokenId = $x; },
            'certificate_bundle_id' => function (string $x) : void { $this->m_certificateBundleId = $x; },
        ];
    }


    # Accessors
    public function getAuthTokenId() : string { return $this->m_authTokenId; }
    public function getCertificateBundleId() : string { return $this->m_certificateBundleId; }
}
