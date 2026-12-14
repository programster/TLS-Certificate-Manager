<?php

/*
 * Works out which address a request really came from. Behind a reverse proxy, every request arrives from the proxy, so
 * the proxy says who it's passing on in a header: the last entry of X-Forwarded-For for PROXY_MODE "normal", or
 * CF-Connecting-IP for "cloudflare". That header is only believed from the proxies listed in TRUSTED_PROXIES (see
 * Config), as anyone else could write whatever they liked in it.
 */

use Darsyn\IP\Exception\InvalidIpAddressException;
use Darsyn\IP\Version\Multi;
use Psr\Http\Message\ServerRequestInterface;

final readonly class ClientIpAddress
{
    private Multi $m_ipAddress;


    public function __construct(Multi $ipAddress)
    {
        $this->m_ipAddress = $ipAddress;
    }


    /**
     * Work out the address a request came from: the proxy's header if it's from a trusted proxy, or the address of
     * whatever connected otherwise.
     *
     * @throws RuntimeException - if the connection's own address isn't known, which the web server always gives, or a
     * trusted proxy's header has no valid address, which means the proxy isn't set up as PROXY_MODE says.
     */
    public static function createUsingRequest(ServerRequestInterface $request) : self
    {
        $remoteAddress = $request->getServerParams()['REMOTE_ADDR'] ?? null;

        try
        {
            $connectedFrom = Multi::factory(is_string($remoteAddress) ? $remoteAddress : "");
        }
        catch (InvalidIpAddressException $exception)
        {
            throw new RuntimeException("The request's REMOTE_ADDR isn't an IP address.", 0, $exception);
        }

        $config = SiteSpecific::getConfig();
        $mode = $config->getProxyMode();

        # With no trusted proxy in between, the headers could say anything, so the connection's own address is used.
        if ($mode === ProxyModeEnum::NONE || !$config->getTrustedProxies()->containsAddress($connectedFrom))
        {
            $ipAddress = $connectedFrom;
        }
        else
        {
            $ipAddress = self::readProxyHeader($request, $mode);
        }

        return new self($ipAddress);
    }


    /**
     * The address as it's usually written, e.g. "203.0.113.5" for an IPv4 address, even if it arrived as IPv6.
     */
    public function toString() : string
    {
        return $this->m_ipAddress->getProtocolAppropriateAddress();
    }


    /**
     * Read the client's address from the header a trusted proxy adds.
     * @throws RuntimeException - if the header has no valid address.
     */
    private static function readProxyHeader(ServerRequestInterface $request, ProxyModeEnum $mode) : Multi
    {
        # A proxy appends the address that connected to it, so the last entry is the one the trusted proxy added, and
        # any before it were sent by the client, who could have made them up.
        $forwardedForEntries = explode(",", $request->getHeaderLine('X-Forwarded-For'));
        $lastForwardedFor = trim($forwardedForEntries[array_key_last($forwardedForEntries)]);

        $headerValue = match ($mode) {
            ProxyModeEnum::NORMAL => $lastForwardedFor,
            ProxyModeEnum::CLOUDFLARE => trim($request->getHeaderLine('CF-Connecting-IP')),
            ProxyModeEnum::NONE => throw new RuntimeException("PROXY_MODE \"none\" has no proxy header to read."),
        };

        try
        {
            $ipAddress = Multi::factory($headerValue);
        }
        catch (InvalidIpAddressException $exception)
        {
            $header = ($mode === ProxyModeEnum::NORMAL) ? "X-Forwarded-For" : "CF-Connecting-IP";
            $message = "PROXY_MODE is \"{$mode->value}\", but the trusted proxy's {$header} has no valid address.";
            throw new RuntimeException($message, 0, $exception);
        }

        return $ipAddress;
    }


    # Accessors
    public function getIpAddress() : Multi { return $this->m_ipAddress; }
}
