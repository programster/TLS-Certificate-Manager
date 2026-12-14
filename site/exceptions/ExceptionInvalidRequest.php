<?php

/*
 * A request that can't be acted on as it is, e.g. a missing or invalid field.
 */

use Programster\Http\HttpCode;

final class ExceptionInvalidRequest extends AbstractRequestException
{
    public function getHttpCode() : HttpCode
    {
        return HttpCode::BAD_REQUEST;
    }
}
