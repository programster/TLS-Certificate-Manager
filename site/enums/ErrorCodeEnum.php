<?php

/*
 * The application-specific codes in the API's error responses ({ "error": { "message": "...", "code": -1 } }), which
 * let a client tell apart errors that share an HTTP status. They're not HTTP status codes, and must never change.
 */

enum ErrorCodeEnum : int
{
    case UNKNOWN = -1;
    case NO_SUCH_ENDPOINT = 1;
    case METHOD_NOT_ALLOWED = 2;
    case INVALID_JSON = 3;
    case AUTHENTICATION_FAILED = 4;
    case PERMISSION_DENIED = 5;
    case MISSING_FIELDS = 6;
    case INVALID_FIELD = 7;
    case NO_SUCH_CERTIFICATE_BUNDLE = 8;
    case NO_SUCH_AUTH_TOKEN = 9;
    case NO_SUCH_ASSIGNMENT = 10;
    case CERTIFICATE_BUNDLE_EXISTS = 11;
    case AUTH_TOKEN_NAME_TAKEN = 12;
    case ALREADY_ASSIGNED = 13;
    case CANNOT_BE_ASSIGNED = 14;
    case CROSS_SITE_REQUEST = 15;
    case SIGN_IN_REQUIRED = 16;
    case INVALID_LOG_FILTER = 17;
    case NO_SUCH_ADMIN = 18;
    case ADMIN_EXISTS = 19;
    case CANNOT_DELETE_ADMIN = 20;
    case INVALID_CERTIFICATE = 21;
    case EMAIL_ADDRESS_TAKEN = 22;
}
