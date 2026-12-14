<?php

/*
 * A request for something that doesn't exist, e.g. a certificate bundle that's been deleted.
 */

use Programster\Http\HttpCode;

final class ExceptionNotFound extends AbstractRequestException
{
    public function getHttpCode() : HttpCode
    {
        return HttpCode::NOT_FOUND;
    }
}
