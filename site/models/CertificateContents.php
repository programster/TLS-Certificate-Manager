<?php

/*
 * What a certificate bundle holds, as PEM text: the certificate, its chain, the two together (the "fullchain"), and the
 * private key. They're kept as they're given, as the API has always stored them, so a tool that uploads its renewed
 * certificates gets back exactly what it sent. CertificateUpload checks them, for the web interface.
 */

final readonly class CertificateContents
{
    private string $m_cert;
    private string $m_chain;
    private string $m_fullchain;
    private string $m_privateKey;


    public function __construct(string $cert, string $chain, string $fullchain, string $privateKey)
    {
        $this->m_cert = $cert;
        $this->m_chain = $chain;
        $this->m_fullchain = $fullchain;
        $this->m_privateKey = $privateKey;
    }


    /**
     * Create the contents from a form in the web interface, checked, so a mistake is caught before it's given to the
     * servers that use the bundle: the certificate must be one OpenSSL can read, and the private key must belong to
     * it. Pasted text has its line endings normalised.
     *
     * @param string $cert - the certificate, e.g. certbot's cert.pem.
     *
     * @param string $chain - the certificates that issued it, e.g. certbot's chain.pem.
     *
     * @param string $fullchain - the two together, e.g. certbot's fullchain.pem, or "" to make it from them.
     *
     * @param string $privateKey - the private key, e.g. certbot's privkey.pem.
     *
     * @return CertificateContents
     *
     * @throws ExceptionInvalidRequest - if the certificate can't be read, or the key doesn't belong to it.
     */
    public static function createChecked(string $cert, string $chain, string $fullchain, string $privateKey) : self
    {
        $cert = self::normalisePem($cert);
        $chain = self::normalisePem($chain);
        $fullchain = (trim($fullchain) === "") ? $cert . $chain : self::normalisePem($fullchain);
        $contents = new self($cert, $chain, $fullchain, self::normalisePem($privateKey));

        if (!CertificateDetails::createFromContents($contents)->doesKeyMatch())
        {
            $message = "The private key doesn't belong to the certificate. Check they're from the same renewal.";
            throw new ExceptionInvalidRequest($message, ErrorCodeEnum::INVALID_CERTIFICATE);
        }

        return $contents;
    }


    /**
     * Get a copy, with some parts replaced, e.g. by an API request that only sends a new certificate and key.
     */
    public function withParts(?string $cert, ?string $chain, ?string $fullchain, ?string $privateKey) : self
    {
        return new self(
            $cert ?? $this->m_cert,
            $chain ?? $this->m_chain,
            $fullchain ?? $this->m_fullchain,
            $privateKey ?? $this->m_privateKey
        );
    }


    /**
     * PEM text with Unix line endings, no space around it, and a newline at the end, as files have.
     */
    private static function normalisePem(string $pem) : string
    {
        $trimmed = trim(str_replace("\r\n", "\n", $pem));
        return ($trimmed === "") ? "" : $trimmed . "\n";
    }


    # Accessors
    public function getCert() : string { return $this->m_cert; }
    public function getChain() : string { return $this->m_chain; }
    public function getFullchain() : string { return $this->m_fullchain; }
    public function getPrivateKey() : string { return $this->m_privateKey; }
}
