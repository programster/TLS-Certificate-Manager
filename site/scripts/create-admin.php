<?php

/*
 * Creates an administrator, who can sign in to the web interface. It asks for the username, the password, and
 * (optionally) the email address their password reset links are sent to, rather than taking them as arguments, so the
 * password never appears in the process list or the shell's history. Run it in the container, with a terminal:
 *
 *     docker exec --interactive --tty tls-certificate-manager php /var/www/site/scripts/create-admin.php
 */

require_once(__DIR__ . '/../bootstrap.php');


/**
 * Ask a question on the terminal, and read the answer, without showing what's typed if it's secret.
 * @throws RuntimeException - if there's no terminal to ask on, or nothing could be read.
 */
function ask(string $question, bool $isSecret) : string
{
    if (!stream_isatty(STDIN))
    {
        throw new RuntimeException("This needs a terminal: run it with docker exec --interactive --tty.");
    }

    fwrite(STDOUT, $question);

    if ($isSecret)
    {
        shell_exec('stty -echo');
    }

    $answer = fgets(STDIN);

    if ($isSecret)
    {
        shell_exec('stty echo');
        fwrite(STDOUT, PHP_EOL);
    }

    if ($answer === false)
    {
        throw new RuntimeException("Nothing was entered.");
    }

    return rtrim($answer, "\r\n");
}


function main() : void
{
    $username = new AdminUsername(ask("Username: ", false));
    $password = ask("Password (at least " . NewAdminPassword::MIN_LENGTH . " characters): ", true);
    $confirmation = ask("Password again: ", true);

    if (!hash_equals($password, $confirmation))
    {
        throw new RuntimeException("The passwords don't match, so no administrator was created.");
    }

    $emailValue = trim(ask("Email address, for password resets (optional, press Enter to skip): ", false));
    $email = ($emailValue === "") ? null : new EmailAddress($emailValue);
    $account = AdminAccountRecord::createNew($username, new NewAdminPassword($password), $email);
    $context = ['admin_id' => (string) $account->getId()];
    $message = "Created the administrator {$username->toString()}, from the command line.";
    SiteSpecific::getLogger()->info($message, $context);
    fwrite(STDOUT, "Created the administrator \"{$username->toString()}\". They can sign in now." . PHP_EOL);
}


try
{
    main();
}
catch (InvalidArgumentException | RuntimeException | ExceptionConflict $exception)
{
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
