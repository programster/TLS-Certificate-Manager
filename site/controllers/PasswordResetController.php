<?php

/*
 * Resetting a forgotten password by email, for an administrator who has given an email address (see ViewAdminsPage):
 *
 * 1. /forgot-password asks for the address, and emails it a link, if it's an administrator's. What's shown is the same
 *    whether it is or not, so the form can't be used to find out which addresses are administrators'. Each address
 *    the requests come from can only ask so often (see ThrottledActionEnum), and each administrator can only be sent
 *    so many links at once (see PasswordResetTokens).
 *
 * 2. The link opens /reset-password, which asks for the new password. Opening it doesn't use the link up, as some mail
 *    programs open links to check them. Setting the password does, along with every other link they were sent, and
 *    signs out every browser that signed in before (see RequireSignInMiddleware).
 *
 * It only works when the site has email settings (see SiteEmail).
 */

use Programster\AbstractView\AbstractView;
use Programster\Http\HttpCode;
use Programster\Phpmailer\ExceptionFailedToSendEmail;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

final class PasswordResetController extends AbstractSlimController
{
    public static function registerRoutes(App $app) : void
    {
        $showForgotPassword = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleForgotPasswordPage();
        };

        $sendResetLink = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleSendResetLink();
        };

        $showResetPassword = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleResetPasswordPage();
        };

        $resetPassword = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleResetPassword();
        };

        $app->get('/forgot-password', $showForgotPassword);
        $app->post('/forgot-password', $sendResetLink);
        $app->get('/reset-password', $showResetPassword);
        $app->post('/reset-password', $resetPassword);
    }


    private function handleForgotPasswordPage() : ResponseInterface
    {
        if (SiteEmail::isSetUp())
        {
            $response = $this->createResponse(new ViewForgotPasswordPage(""), "Reset your password", HttpCode::OK);
        }
        else
        {
            $response = $this->createNotSetUpResponse();
        }

        return $response;
    }


    private function handleSendResetLink() : ResponseInterface
    {
        $ipAddress = ClientIpAddress::createUsingRequest($this->m_request);
        $throttle = AddressThrottle::create(ThrottledActionEnum::PASSWORD_RESET_REQUEST);
        $now = time();
        $waitSeconds = $throttle->fetchWaitSeconds($ipAddress, $now);

        if (!SiteEmail::isSetUp())
        {
            $response = $this->createNotSetUpResponse();
        }
        elseif ($waitSeconds > 0)
        {
            $wait = AddressThrottle::describeWait($waitSeconds);
            $message = "Too many password resets have been asked for. Please try again in {$wait}.";
            $page = new ViewForgotPasswordPage($message);
            $response = $this->createResponse($page, "Reset your password", HttpCode::TOO_MANY_REQUESTS);
        }
        else
        {
            $throttle->recordAttempt($ipAddress, $now);
            $body = $this->readBody();

            try
            {
                $email = new EmailAddress(is_string($body['email'] ?? null) ? $body['email'] : "");
                $this->sendResetLink($email, SiteEmail::loadSettings(), $ipAddress, $now);

                $message = "If {$email->toString()} is an administrator's email address, we've sent it a link to set "
                    . "a new password. It works once, for " . PasswordResetTokens::LIFETIME_DESCRIPTION . ". If it "
                    . "doesn't arrive, check your spam folder.";

                $page = new ViewSignedOutMessagePage("Check your email", $message, "/sign-in", "Back to signing in");
                $response = $this->createResponse($page, "Check your email", HttpCode::OK);
            }
            catch (InvalidArgumentException $exception)
            {
                $page = new ViewForgotPasswordPage($exception->getMessage());
                $response = $this->createResponse($page, "Reset your password", HttpCode::BAD_REQUEST);
            }
        }

        return $response;
    }


    private function handleResetPasswordPage() : ResponseInterface
    {
        $secret = $this->m_request->getQueryParams()['token'] ?? "";
        $secret = is_string($secret) ? $secret : "";

        try
        {
            $admin = PasswordResetTokens::create()->loadAdminUsing($secret, time());
            $page = new ViewResetPasswordPage($secret, $admin, "");
            $response = $this->createResponse($page, "Set a new password", HttpCode::OK);
        }
        catch (ExceptionInvalidResetLink)
        {
            $response = $this->createInvalidLinkResponse();
        }

        return $response;
    }


    private function handleResetPassword() : ResponseInterface
    {
        $body = $this->readBody();
        $secret = is_string($body['token'] ?? null) ? $body['token'] : "";
        $newPassword = is_string($body['new_password'] ?? null) ? $body['new_password'] : "";
        $confirmation = is_string($body['confirm_password'] ?? null) ? $body['confirm_password'] : "";

        try
        {
            $admin = PasswordResetTokens::create()->loadAdminUsing($secret, time());

            try
            {
                if (!hash_equals($newPassword, $confirmation))
                {
                    throw new InvalidArgumentException("The two passwords don't match, so it wasn't changed.");
                }

                $admin->changePassword(new NewAdminPassword($newPassword));

                $context = [
                    'admin_id' => (string) $admin->getId(),
                    'ip_address' => ClientIpAddress::createUsingRequest($this->m_request)->toString(),
                ];

                SiteSpecific::getLogger()->info("{$admin->getUsername()} reset their password by email.", $context);
                $message = "Your password has been changed, and every browser signed in as you has been signed out.";
                $page = new ViewSignedOutMessagePage("Password changed", $message, "/sign-in", "Sign in");
                $response = $this->createResponse($page, "Password changed", HttpCode::OK);
            }
            catch (InvalidArgumentException $exception)
            {
                $page = new ViewResetPasswordPage($secret, $admin, $exception->getMessage());
                $response = $this->createResponse($page, "Set a new password", HttpCode::BAD_REQUEST);
            }
        }
        catch (ExceptionInvalidResetLink)
        {
            $response = $this->createInvalidLinkResponse();
        }

        return $response;
    }


    /**
     * Email a reset link to the administrator with the address, if there is one, logging what happened. Nothing is
     * said to whoever asked, so they can't tell whether it's an administrator's address.
     */
    private function sendResetLink(
        EmailAddress $email,
        EmailSettings $settings,
        ClientIpAddress $ipAddress,
        int $now
    ) : void
    {
        $logger = SiteSpecific::getLogger();
        $context = ['ip_address' => $ipAddress->toString()];

        try
        {
            $admin = AdminAccountTable::getInstance()->loadUsingEmailAddress($email);
            $context['admin_id'] = (string) $admin->getId();
            $secret = PasswordResetTokens::create()->createSecretFor($admin, $now);
            $url = $settings->createSiteUrl("/reset-password?token=" . rawurlencode($secret));
            (new PasswordResetEmail($admin, $url))->send($settings);
            $logger->info("Emailed {$admin->getUsername()} a password reset link.", $context);
        }
        catch (ExceptionNotFound)
        {
            $context['email'] = mb_substr($email->toString(), 0, EmailAddress::MAX_LENGTH);
            $logger->notice("A password reset was asked for an address that isn't an administrator's.", $context);
        }
        catch (ExceptionTooManyResetLinks)
        {
            $message = "A password reset link wasn't sent, as the administrator has been sent "
                . PasswordResetTokens::MAX_PER_ADMIN . " that haven't expired yet.";

            $logger->warning($message, $context);
        }
        catch (ExceptionFailedToSendEmail $exception)
        {
            $context['exception'] = $exception;
            $logger->error("A password reset email couldn't be sent.", $context);
        }
    }


    private function createNotSetUpResponse() : ResponseInterface
    {
        $message = "Passwords can't be reset by email, as the site isn't set up to send email (on its Settings page). "
            . "Ask another administrator to add you again, with a new password.";

        $page = new ViewSignedOutMessagePage("Can't reset passwords", $message, "/sign-in", "Back to signing in");
        return $this->createResponse($page, "Can't reset passwords", HttpCode::NOT_FOUND);
    }


    private function createInvalidLinkResponse() : ResponseInterface
    {
        $message = "This link doesn't work, as it has already been used, or has expired. Links work once, for "
            . PasswordResetTokens::LIFETIME_DESCRIPTION . ", and stop working when the password or email address is "
            . "changed.";

        $page = new ViewSignedOutMessagePage("Link expired", $message, "/forgot-password", "Ask for a new link");
        return $this->createResponse($page, "Link expired", HttpCode::GONE);
    }


    private function createResponse(AbstractView $page, string $title, HttpCode $httpCode) : ResponseInterface
    {
        return SlimLib::createHtmlResponse($this->m_response, new ViewSignedOutShell($page, $title), $httpCode);
    }
}
