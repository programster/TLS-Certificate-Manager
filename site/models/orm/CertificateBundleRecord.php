<?php

/*
 * One certificate bundle: a certificate, its chain, the two together (the "fullchain", as web servers want it), and
 * its private key, all as PEM text, with a name to know it by. Its ID is chosen by whoever creates it, so a tool that
 * renews certificates can create a bundle and keep updating it with the same ID.
 */

use Programster\PgsqlObjects\AbstractRecord;
use Programster\PgsqlObjects\CacheMode;
use Programster\PgsqlObjects\Exceptions\ExceptionInvalidId;
use Programster\PgsqlObjects\TableInterface;

final class CertificateBundleRecord extends AbstractRecord
{
    # The longest a name can be, as the certificate_bundle table's column allows.
    public const int MAX_NAME_LENGTH = 255;

    private string $m_name;
    private string $m_cert;
    private string $m_chain;
    private string $m_fullchain;
    private string $m_privateKey;
    private int $m_createdAt;
    private int $m_updatedAt;


    /**
     * Create a bundle, and save it. Its contents are stored as they're given: CertificateUpload checks them, for the
     * web interface.
     *
     * @param string $id - its ID, a UUID, of any version.
     *
     * @param string $name - a name to know it by, e.g. its domain. Bundles may share a name.
     *
     * @param CertificateContents $contents - the certificate, chain and private key.
     *
     * @return CertificateBundleRecord
     *
     * @throws ExceptionInvalidRequest - if the ID isn't a UUID, or the name is empty or too long.
     * @throws ExceptionConflict - if there's already a bundle with that ID.
     */
    public static function createNew(string $id, string $name, CertificateContents $contents) : self
    {
        $now = time();

        try
        {
            $bundle = self::createFromArray([
                'id' => $id,
                'name' => self::checkName($name),
                'cert' => $contents->getCert(),
                'chain' => $contents->getChain(),
                'fullchain' => $contents->getFullchain(),
                'private_key' => $contents->getPrivateKey(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        catch (ExceptionInvalidId $exception)
        {
            throw new ExceptionInvalidRequest("The ID needs to be a UUID.", ErrorCodeEnum::INVALID_FIELD);
        }

        $table = CertificateBundleTable::getInstance();
        $existing = $table->loadIds([(string) $bundle->getId()], CacheMode::IGNORE_CACHE);

        if (count($existing) > 0)
        {
            $message = "A certificate bundle with that ID already exists.";
            throw new ExceptionConflict($message, ErrorCodeEnum::CERTIFICATE_BUNDLE_EXISTS);
        }

        $bundle->save();
        return $bundle;
    }


    /**
     * Rename the bundle, and save it.
     * @throws ExceptionInvalidRequest - if the name is empty or too long.
     */
    public function rename(string $name) : void
    {
        $this->update(['name' => self::checkName($name), 'updated_at' => time()]);
    }


    /**
     * Replace the bundle's contents, e.g. with a renewed certificate, and save it.
     */
    public function replaceContents(CertificateContents $contents) : void
    {
        $this->update([
            'cert' => $contents->getCert(),
            'chain' => $contents->getChain(),
            'fullchain' => $contents->getFullchain(),
            'private_key' => $contents->getPrivateKey(),
            'updated_at' => time(),
        ]);
    }


    /**
     * The bundle's contents, as they're stored.
     */
    public function getContents() : CertificateContents
    {
        return new CertificateContents($this->m_cert, $this->m_chain, $this->m_fullchain, $this->m_privateKey);
    }


    public function getTableHandler() : TableInterface
    {
        return CertificateBundleTable::getInstance();
    }


    protected function getAccessorFunctions() : array
    {
        return [
            'name' => function () : string { return $this->m_name; },
            'cert' => function () : string { return $this->m_cert; },
            'chain' => function () : string { return $this->m_chain; },
            'fullchain' => function () : string { return $this->m_fullchain; },
            'private_key' => function () : string { return $this->m_privateKey; },
            'created_at' => function () : int { return $this->m_createdAt; },
            'updated_at' => function () : int { return $this->m_updatedAt; },
        ];
    }


    protected function getSetFunctions() : array
    {
        return [
            'name' => function (string $x) : void { $this->m_name = $x; },
            'cert' => function (string $x) : void { $this->m_cert = $x; },
            'chain' => function (string $x) : void { $this->m_chain = $x; },
            'fullchain' => function (string $x) : void { $this->m_fullchain = $x; },
            'private_key' => function (string $x) : void { $this->m_privateKey = $x; },
            'created_at' => function (int $x) : void { $this->m_createdAt = $x; },
            'updated_at' => function (int $x) : void { $this->m_updatedAt = $x; },
        ];
    }


    /**
     * @return string - the name, with spaces around it removed.
     * @throws ExceptionInvalidRequest - if it's empty or too long.
     */
    private static function checkName(string $name) : string
    {
        $trimmedName = trim($name);

        if ($trimmedName === "" || mb_strlen($trimmedName) > self::MAX_NAME_LENGTH)
        {
            $message = "A certificate bundle's name must be 1 to " . self::MAX_NAME_LENGTH . " characters long.";
            throw new ExceptionInvalidRequest($message, ErrorCodeEnum::INVALID_FIELD);
        }

        return $trimmedName;
    }


    # Accessors
    public function getName() : string { return $this->m_name; }
    public function getCreatedAt() : int { return $this->m_createdAt; }
    public function getUpdatedAt() : int { return $this->m_updatedAt; }
}
