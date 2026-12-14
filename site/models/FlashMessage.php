<?php

/*
 * A message shown once, at the top of the next page, after a form is sent, e.g. "Revoked the token web-server".
 */

final readonly class FlashMessage
{
    private FlashToneEnum $m_tone;
    private string $m_text;


    /**
     * @param FlashToneEnum $tone - how it looks, e.g. SUCCESS for something that worked.
     * @param string $text - the message, as plain text.
     */
    public function __construct(FlashToneEnum $tone, string $text)
    {
        $this->m_tone = $tone;
        $this->m_text = $text;
    }


    # Accessors
    public function getTone() : FlashToneEnum { return $this->m_tone; }
    public function getText() : string { return $this->m_text; }
}
