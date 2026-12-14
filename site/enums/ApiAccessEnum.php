<?php

/*
 * Which auth tokens may call an API endpoint, given to MiddlewareTokenAuth when its route is registered.
 */

enum ApiAccessEnum
{
    # Any valid token. The endpoint checks for itself what the token may do, e.g. which bundles it can read.
    case ANY_TOKEN;

    # Only admin tokens.
    case ADMIN_TOKEN;
}
