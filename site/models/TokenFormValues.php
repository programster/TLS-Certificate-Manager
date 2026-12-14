<?php

/*
 * What was entered in the form to create an auth token, to fill it in again when it's shown again with an error.
 */

final readonly class TokenFormValues
{
    private string $m_name;
    private string $m_description;
    private AuthTokenLevel $m_level;

    /** @var string[] - the IDs of the certificate bundles that were ticked. */
    private array $m_bundleIds;


    /**
     * @param string[] $bundleIds - the IDs of the certificate bundles that were ticked.
     */
    public function __construct(string $name, string $description, AuthTokenLevel $level, array $bundleIds)
    {
        $this->m_name = $name;
        $this->m_description = $description;
        $this->m_level = $level;
        $this->m_bundleIds = $bundleIds;
    }


    /**
     * An empty form, for a reader token, the least it can be.
     */
    public static function createEmpty() : self
    {
        return new self("", "", AuthTokenLevel::NORMAL, []);
    }


    /**
     * The values of a form that was sent.
     *
     * @param array<mixed> $body - the form's fields.
     *
     * @throws ExceptionInvalidRequest - if the level isn't one of the levels, which the form only offers.
     */
    public static function createFromFormBody(array $body) : self
    {
        $levelValue = $body['level'] ?? "";
        $level = (is_string($levelValue) && ctype_digit($levelValue)) ? AuthTokenLevel::tryFrom((int) $levelValue) : null;

        if ($level === null)
        {
            throw new ExceptionInvalidRequest("Choose the token's level.", ErrorCodeEnum::INVALID_FIELD);
        }

        $bundleIds = [];

        foreach ((is_array($body['certificate_bundle_ids'] ?? null) ? $body['certificate_bundle_ids'] : []) as $id)
        {
            if (is_string($id))
            {
                $bundleIds[] = $id;
            }
        }

        $name = is_string($body['name'] ?? null) ? $body['name'] : "";
        $description = is_string($body['description'] ?? null) ? $body['description'] : "";
        return new self($name, $description, $level, $bundleIds);
    }


    public function isBundleTicked(string $bundleId) : bool
    {
        return in_array($bundleId, $this->m_bundleIds, true);
    }


    # Accessors
    public function getName() : string { return $this->m_name; }
    public function getDescription() : string { return $this->m_description; }
    public function getLevel() : AuthTokenLevel { return $this->m_level; }
    /** @return string[] */
    public function getBundleIds() : array { return $this->m_bundleIds; }
}
