<?php

/*
 * A request that was refused, for a reason that's safe to tell whoever made it, e.g. a missing field. Each kind sets
 * its own HTTP status, and SiteErrorHandler turns any that a route doesn't catch into an error response with it.
 */

use Programster\Http\HttpCode;

abstract class AbstractRequestException extends Exception
{
    protected readonly ErrorCodeEnum $m_errorCode;


    /**
     * @param string $message - why it was refused, for whoever made the request.
     * @param ErrorCodeEnum $errorCode - the code for the API's error response.
     */
    public function __construct(string $message, ErrorCodeEnum $errorCode)
    {
        parent::__construct($message);
        $this->m_errorCode = $errorCode;
    }


    /**
     * The HTTP status to respond with.
     */
    abstract public function getHttpCode() : HttpCode;


    # Accessors
    public function getErrorCode() : ErrorCodeEnum { return $this->m_errorCode; }
}
