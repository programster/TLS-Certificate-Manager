<?php

/*
 * The application-specific codes in the API's error responses ({ "error": { "message": "...", "code": -1 } }), which
 * let a client tell apart errors that share an HTTP status. They're not HTTP status codes, and must never change.
 * They're always negative: -1 for an unknown error, and the others counting down from -2.
 */

enum ErrorCodeEnum : int
{
    case UNKNOWN = -1;
    case NO_SUCH_ENDPOINT = -2;
    case METHOD_NOT_ALLOWED = -3;
    case INVALID_JSON = -4;
    case AUTHENTICATION_FAILED = -5;
    case PERMISSION_DENIED = -6;
    case MISSING_FIELDS = -7;
    case INVALID_FIELD = -8;
    case NO_SUCH_CERTIFICATE_BUNDLE = -9;
    case NO_SUCH_AUTH_TOKEN = -10;
    case NO_SUCH_ASSIGNMENT = -11;
    case CERTIFICATE_BUNDLE_EXISTS = -12;
    case AUTH_TOKEN_NAME_TAKEN = -13;
    case ALREADY_ASSIGNED = -14;
    case CANNOT_BE_ASSIGNED = -15;
    case CROSS_SITE_REQUEST = -16;
    case SIGN_IN_REQUIRED = -17;
    case INVALID_LOG_FILTER = -18;
    case NO_SUCH_ADMIN = -19;
    case ADMIN_EXISTS = -20;
    case CANNOT_DELETE_ADMIN = -21;
    case INVALID_CERTIFICATE = -22;
    case EMAIL_ADDRESS_TAKEN = -23;
}
