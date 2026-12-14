<?php

/*
 * What was entered in a certificate bundle's form, to fill it in again when it's shown again with an error, so nothing
 * has to be entered twice. The private key is left out, so it's never sent back to the browser.
 */

final readonly class CertificateFormValues
{
    private string $m_id;
    private string $m_name;
    private string $m_cert;
    private string $m_chain;
    private string $m_fullchain;


    public function __construct(string $id, string $name, string $cert, string $chain, string $fullchain)
    {
        $this->m_id = $id;
        $this->m_name = $name;
        $this->m_cert = $cert;
        $this->m_chain = $chain;
        $this->m_fullchain = $fullchain;
    }


    /**
     * An empty form.
     */
    public static function createEmpty() : self
    {
        return new self("", "", "", "", "");
    }


    /**
     * The values of a form that was sent.
     * @param array<mixed> $body - the form's fields.
     */
    public static function createFromFormBody(array $body) : self
    {
        $read = function (string $name) use ($body) : string {
            $value = $body[$name] ?? "";
            return is_string($value) ? $value : "";
        };

        return new self($read('id'), $read('name'), $read('cert'), $read('chain'), $read('fullchain'));
    }


    # Accessors
    public function getId() : string { return $this->m_id; }
    public function getName() : string { return $this->m_name; }
    public function getCert() : string { return $this->m_cert; }
    public function getChain() : string { return $this->m_chain; }
    public function getFullchain() : string { return $this->m_fullchain; }
}
