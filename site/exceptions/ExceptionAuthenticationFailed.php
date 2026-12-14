<?php

/*
 * An API request without a valid auth token: none was given, its ID doesn't exist, or its secret is wrong. It never
 * says which, so it can't be used to find out which token IDs exist.
 */

use Programster\Http\HttpCode;

final class ExceptionAuthenticationFailed extends AbstractRequestException
{
    public function __construct()
    {
        parent::__construct("Authentication failed", ErrorCodeEnum::AUTHENTICATION_FAILED);
    }


    public function getHttpCode() : HttpCode
    {
        return HttpCode::UNAUTHORIZED;
    }
}
