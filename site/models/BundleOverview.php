<?php

/*
 * A certificate bundle as the lists in the web interface show it: the bundle, what its certificate says (unless it
 * can't be read, as the API stores whatever it's sent), and how many auth tokens have been assigned it.
 */

final readonly class BundleOverview
{
    private CertificateBundleRecord $m_bundle;
    private ?CertificateDetails $m_details;
    private string $m_readError;
    private int $m_numTokens;


    private function __construct(
        CertificateBundleRecord $bundle,
        ?CertificateDetails $details,
        string $readError,
        int $numTokens
    )
    {
        $this->m_bundle = $bundle;
        $this->m_details = $details;
        $this->m_readError = $readError;
        $this->m_numTokens = $numTokens;
    }


    /**
     * Read a bundle's certificate, and count its tokens. It queries the database for those.
     */
    public static function createForBundle(CertificateBundleRecord $bundle) : self
    {
        $numTokens = count(AuthTokenTable::getInstance()->loadAssignedToBundle((string) $bundle->getId()));

        try
        {
            $details = CertificateDetails::createFromContents($bundle->getContents());
            $overview = new self($bundle, $details, "", $numTokens);
        }
        catch (ExceptionInvalidRequest $exception)
        {
            $overview = new self($bundle, null, $exception->getMessage(), $numTokens);
        }

        return $overview;
    }


    /**
     * Whether it needs looking at: its certificate can't be read, has expired or expires soon, or something in the
     * bundle doesn't go with it.
     */
    public function needsAttention(int $now) : bool
    {
        return ($this->m_details === null || count($this->m_details->getProblems($now)) > 0);
    }


    public function isReadable() : bool
    {
        return ($this->m_details !== null);
    }


    /**
     * What its certificate says.
     * @throws LogicException - if it couldn't be read, which isReadable() says.
     */
    public function getDetails() : CertificateDetails
    {
        if ($this->m_details === null)
        {
            throw new LogicException("The certificate couldn't be read, so it has no details. Check isReadable().");
        }

        return $this->m_details;
    }


    # Accessors
    public function getBundle() : CertificateBundleRecord { return $this->m_bundle; }
    public function getReadError() : string { return $this->m_readError; }
    public function getNumTokens() : int { return $this->m_numTokens; }
}
