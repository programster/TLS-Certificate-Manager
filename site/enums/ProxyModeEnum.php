<?php

/*
 * How the site finds the address of the client that made a request, from the PROXY_MODE setting. Behind a reverse
 * proxy, the request comes from the proxy, which says who it's passing it on for in a header, but that header is only
 * believed when the request really came from one of TRUSTED_PROXIES.
 */

enum ProxyModeEnum : string
{
    # Not behind a proxy: the client is whoever connected.
    case NONE = "none";

    # Behind a proxy that adds the client's address to the end of X-Forwarded-For, such as nginx with
    # "proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;".
    case NORMAL = "normal";

    # Behind Cloudflare, which puts the client's address in CF-Connecting-IP.
    case CLOUDFLARE = "cloudflare";
}
