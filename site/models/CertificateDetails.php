<?php

/*
 * What a certificate bundle's certificate says, read with OpenSSL, for the web interface: who it's for, who issued it,
 * when it's valid, its fingerprint, and whether the rest of the bundle goes with it. The private key is only used to
 * check it matches the certificate, and nothing about it is kept.
 */

final readonly class CertificateDetails
{
    private const string CERTIFICATE_PATTERN =
        '/-----BEGIN CERTIFICATE-----[A-Za-z0-9+\/=\s]+-----END CERTIFICATE-----/';

    private string $m_commonName;

    /** @var string[] - the names it's valid for, e.g. ["example.com", "*.example.com"]. */
    private array $m_subjectAltNames;

    private string $m_issuer;
    private int $m_validFrom;
    private int $m_validTo;
    private string $m_serialNumber;
    private string $m_fingerprint;
    private int $m_numChainCertificates;
    private bool $m_doesKeyMatch;
    private bool $m_doesFullchainMatch;


    /**
     * @param string[] $subjectAltNames
     */
    private function __construct(
        string $commonName,
        array $subjectAltNames,
        string $issuer,
        int $validFrom,
        int $validTo,
        string $serialNumber,
        string $fingerprint,
        int $numChainCertificates,
        bool $doesKeyMatch,
        bool $doesFullchainMatch
    )
    {
        $this->m_commonName = $commonName;
        $this->m_subjectAltNames = $subjectAltNames;
        $this->m_issuer = $issuer;
        $this->m_validFrom = $validFrom;
        $this->m_validTo = $validTo;
        $this->m_serialNumber = $serialNumber;
        $this->m_fingerprint = $fingerprint;
        $this->m_numChainCertificates = $numChainCertificates;
        $this->m_doesKeyMatch = $doesKeyMatch;
        $this->m_doesFullchainMatch = $doesFullchainMatch;
    }


    /**
     * Read a bundle's certificate.
     * @throws ExceptionInvalidRequest - if its certificate isn't a PEM certificate OpenSSL can read.
     */
    public static function createFromContents(CertificateContents $contents) : self
    {
        $certificates = self::findCertificates($contents->getCert());

        if (count($certificates) !== 1)
        {
            $message = "The certificate must be exactly one PEM certificate (\"-----BEGIN CERTIFICATE-----\"), "
                . "but has " . count($certificates) . ".";

            throw new ExceptionInvalidRequest($message, ErrorCodeEnum::INVALID_CERTIFICATE);
        }

        $certificate = openssl_x509_read($certificates[0]);
        $info = ($certificate === false) ? false : openssl_x509_parse($certificate);
        $fingerprint = ($certificate === false) ? false : openssl_x509_fingerprint($certificate, 'sha256');

        if ($certificate === false || $info === false || $fingerprint === false)
        {
            $message = "OpenSSL couldn't read the certificate.";
            throw new ExceptionInvalidRequest($message, ErrorCodeEnum::INVALID_CERTIFICATE);
        }

        $chain = self::findCertificates($contents->getChain());
        $fullchain = self::findCertificates($contents->getFullchain());
        $key = openssl_pkey_get_private($contents->getPrivateKey());
        $doesKeyMatch = ($key !== false && openssl_x509_check_private_key($certificate, $key));

        $extensions = is_array($info['extensions'] ?? null) ? $info['extensions'] : [];

        return new self(
            self::readName($info['subject'] ?? []),
            self::readSubjectAltNames($extensions['subjectAltName'] ?? ""),
            self::readName($info['issuer'] ?? []),
            self::readInt($info['validFrom_time_t'] ?? 0),
            self::readInt($info['validTo_time_t'] ?? 0),
            self::readString($info['serialNumberHex'] ?? ""),
            implode(":", str_split(strtoupper($fingerprint), 2)),
            count($chain),
            $doesKeyMatch,
            ($fullchain === array_merge($certificates, $chain))
        );
    }


    public function getExpiryStatus(int $now) : ExpiryStatusEnum
    {
        return ExpiryStatusEnum::createUsingExpiryTime($this->m_validTo, $now);
    }


    /**
     * What's wrong with the bundle, as sentences, e.g. that its private key isn't the certificate's. Empty if nothing.
     * @return string[]
     */
    public function getProblems(int $now) : array
    {
        $problems = [];

        if (!$this->m_doesKeyMatch)
        {
            $problems[] = "The private key doesn't belong to the certificate, so servers using it can't serve HTTPS.";
        }

        if ($this->m_numChainCertificates === 0)
        {
            $problems[] = "The chain is empty, so browsers may not trust the certificate.";
        }

        if (!$this->m_doesFullchainMatch)
        {
            $problems[] = "The fullchain isn't the certificate followed by the chain.";
        }

        if ($this->m_validFrom > $now)
        {
            $problems[] = "The certificate isn't valid yet.";
        }

        $status = $this->getExpiryStatus($now);

        if ($status === ExpiryStatusEnum::EXPIRED)
        {
            $problems[] = "The certificate has expired.";
        }
        elseif ($status === ExpiryStatusEnum::EXPIRING_SOON)
        {
            $problems[] = "The certificate expires within " . ExpiryStatusEnum::EXPIRING_SOON_DAYS . " days, so it "
                . "may have failed to renew.";
        }

        return $problems;
    }


    /**
     * Find the PEM certificates in some text, in order, each normalised, so they can be compared.
     * @return string[]
     */
    private static function findCertificates(string $text) : array
    {
        $certificates = [];
        preg_match_all(self::CERTIFICATE_PATTERN, $text, $matches);

        foreach ($matches[0] as $match)
        {
            $base64 = preg_replace('/\s+|-----[A-Z ]+-----/', '', $match);
            $body = chunk_split((string) $base64, 64, "\n");
            $certificates[] = "-----BEGIN CERTIFICATE-----\n{$body}-----END CERTIFICATE-----\n";
        }

        return $certificates;
    }


    /**
     * A subject's or issuer's name: its common name, or its organisation if it has none.
     * @param mixed $fields - the subject or issuer from openssl_x509_parse(), e.g. ["CN" => "example.com"].
     */
    private static function readName(mixed $fields) : string
    {
        $fields = is_array($fields) ? $fields : [];
        $name = $fields['CN'] ?? $fields['O'] ?? "";
        $parts = is_array($name) ? array_map(self::readString(...), $name) : [self::readString($name)];
        return implode(", ", $parts);
    }


    /**
     * A value from openssl_x509_parse() that should be a string (or a number), or "" if it's anything else.
     */
    private static function readString(mixed $value) : string
    {
        return (is_string($value) || is_int($value)) ? (string) $value : "";
    }


    /**
     * A value from openssl_x509_parse() that should be a whole number, such as a time, or 0 if it's anything else.
     */
    private static function readInt(mixed $value) : int
    {
        return (is_int($value) || (is_string($value) && ctype_digit($value))) ? (int) $value : 0;
    }


    /**
     * The names in a subjectAltName extension, e.g. "DNS:example.com, DNS:*.example.com".
     * @return string[]
     */
    private static function readSubjectAltNames(mixed $extension) : array
    {
        $names = [];

        foreach (explode(",", is_string($extension) ? $extension : "") as $entry)
        {
            $entry = trim($entry);

            if ($entry !== "")
            {
                $names[] = str_starts_with($entry, "DNS:") ? substr($entry, 4) : $entry;
            }
        }

        return $names;
    }


    # Accessors
    public function getCommonName() : string { return $this->m_commonName; }
    /** @return string[] */
    public function getSubjectAltNames() : array { return $this->m_subjectAltNames; }
    public function getIssuer() : string { return $this->m_issuer; }
    public function getValidFrom() : int { return $this->m_validFrom; }
    public function getValidTo() : int { return $this->m_validTo; }
    public function getSerialNumber() : string { return $this->m_serialNumber; }
    public function getFingerprint() : string { return $this->m_fingerprint; }
    public function getNumChainCertificates() : int { return $this->m_numChainCertificates; }
    public function doesKeyMatch() : bool { return $this->m_doesKeyMatch; }
    public function doesFullchainMatch() : bool { return $this->m_doesFullchainMatch; }
}
