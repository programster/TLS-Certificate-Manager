<?php

/*
 * A request that isn't allowed, e.g. a token reading a bundle it hasn't been assigned, or a form sent from another site.
 */

use Programster\Http\HttpCode;

final class ExceptionForbiddenRequest extends AbstractRequestException
{
    public function getHttpCode() : HttpCode
    {
        return HttpCode::FORBIDDEN;
    }
}
