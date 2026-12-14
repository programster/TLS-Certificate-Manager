<?php

/*
 * A password reset link that doesn't work: it was never sent, has been used, or has expired (see PasswordResetTokens).
 */

final class ExceptionInvalidResetLink extends Exception
{
}
