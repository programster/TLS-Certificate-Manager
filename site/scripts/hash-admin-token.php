<?php

/*
 * Makes a secret for the admin auth token set in the environment, and the ADMIN_AUTH_TOKEN_HASH setting for it: the
 * base64 of a password_hash() of the secret. The secret starts with "admin_", like those of admin tokens made in the
 * web interface (see TokenSecretLib), so it's clear what it is wherever it's kept. It's printed once, as only the hash
 * is kept, so it can't be recovered. It needs no settings or database, so it can be run from the image before the site
 * is set up:
 *
 *     docker run --rm tls-cert-manager php scripts/hash-admin-token.php
 */

# Only the two classes it needs, rather than the bootstrap, which needs the site's settings.
require_once(__DIR__ . '/../enums/AuthTokenLevel.php');
require_once(__DIR__ . '/../libs/TokenSecretLib.php');

$secret = TokenSecretLib::generate(AuthTokenLevel::ADMIN);
$hash = base64_encode(password_hash($secret, PASSWORD_DEFAULT));

$output = <<<OUTPUT
The admin token's secret, to keep somewhere safe (e.g. a password manager), as it won't be shown again:

    {$secret}

The setting for the .env file:

ADMIN_AUTH_TOKEN_HASH="{$hash}"

OUTPUT;

fwrite(STDOUT, $output);
