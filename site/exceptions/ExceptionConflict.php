<?php

/*
 * A request that clashes with what already exists, e.g. a second auth token with the same name.
 */

use Programster\Http\HttpCode;

final class ExceptionConflict extends AbstractRequestException
{
    public function getHttpCode() : HttpCode
    {
        return HttpCode::CONFLICT;
    }
}
