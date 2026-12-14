<?php

/*
 * The web interface's Settings page: saving how the site sends email (which overrides the environment's, see
 * SiteEmail), sending a test email with the settings in use, and removing the saved ones. Changes are logged, but never
 * the SMTP password.
 */

use Programster\Http\HttpCode;
use Programster\Phpmailer\Contact;
use Programster\Phpmailer\ContactCollection;
use Programster\Phpmailer\ExceptionFailedToSendEmail;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

final class SettingsController extends AbstractSlimController
{
    public static function registerRoutes(App $app) : void
    {
        $showSettings = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleSettingsPage();
        };

        $saveEmail = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleSaveEmail();
        };

        $sendTestEmail = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleSendTestEmail();
        };

        $removeEmail = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleRemoveEmail();
        };

        $app->get('/settings', $showSettings);
        $app->post('/settings/email', $saveEmail);
        $app->post('/settings/email/test', $sendTestEmail);
        $app->post('/settings/email/remove', $removeEmail);
    }


    private function handleSettingsPage() : ResponseInterface
    {
        $source = SiteEmail::loadSource();

        $values = ($source === EmailSettingsSourceEnum::NONE)
            ? EmailSettingsFormValues::createEmpty()
            : EmailSettingsFormValues::createFromSettings(SiteEmail::loadSettings());

        return $this->createSettingsPageResponse($source, $values, "", HttpCode::OK);
    }


    private function handleSaveEmail() : ResponseInterface
    {
        $body = $this->readBody();
        $source = SiteEmail::loadSource();

        # An empty password keeps the one in use, whether it was saved here or is the environment's.
        $currentPassword = ($source === EmailSettingsSourceEnum::NONE)
            ? ""
            : SiteEmail::loadSettings()->getSmtpPassword();

        try
        {
            $settings = EmailSettings::createFromForm($body, $currentPassword);
            EmailSettingsStore::create()->save($settings, time());

            $context = [
                'admin_id' => (string) SignedInAdmin::getFromRequest($this->m_request)->getId(),
                'smtp_host' => $settings->getSmtpHost(),
                'smtp_port' => $settings->getSmtpPort(),
                'from_address' => $settings->getFromAddress()->toString(),
            ];

            SiteSpecific::getLogger()->info("Changed the email settings.", $context);
            $message = "Saved the email settings. Send a test email to check they work.";
            $response = $this->createRedirectWithFlash("/settings", FlashToneEnum::SUCCESS, $message);
        }
        catch (InvalidArgumentException $exception)
        {
            $values = EmailSettingsFormValues::createFromForm($body, $currentPassword !== "");
            $message = $exception->getMessage();
            $response = $this->createSettingsPageResponse($source, $values, $message, HttpCode::BAD_REQUEST);
        }

        return $response;
    }


    private function handleSendTestEmail() : ResponseInterface
    {
        $body = $this->readBody();
        $admin = SignedInAdmin::getFromRequest($this->m_request);
        $context = ['admin_id' => (string) $admin->getId()];

        try
        {
            $to = new EmailAddress(is_string($body['test_address'] ?? null) ? $body['test_address'] : "");
            $context['to'] = $to->toString();
            $settings = SiteEmail::loadSettings();

            $plaintext = "This is a test email from the TLS Certificate Manager at {$settings->getSiteUrl()}, sent by "
                . "{$admin->getUsername()}. It shows the site's email settings work.";

            $settings->createEmailer()->send(
                subject: "Test email from the TLS Certificate Manager",
                plaintextMessage: $plaintext,
                htmlMessage: null,
                to: new ContactCollection(new Contact($to->toString(), null))
            );

            SiteSpecific::getLogger()->info("Sent a test email.", $context);
            $message = "Sent a test email to {$to->toString()}. If it doesn't arrive, check its spam folder.";
            $response = $this->createRedirectWithFlash("/settings", FlashToneEnum::SUCCESS, $message);
        }
        catch (InvalidArgumentException | ExceptionEmailNotSetUp $exception)
        {
            $response = $this->createRedirectWithFlash("/settings", FlashToneEnum::DANGER, $exception->getMessage());
        }
        catch (ExceptionFailedToSendEmail $exception)
        {
            $context['exception'] = $exception;
            SiteSpecific::getLogger()->warning("A test email couldn't be sent.", $context);
            $message = "The test email couldn't be sent: {$exception->getMessage()}";
            $response = $this->createRedirectWithFlash("/settings", FlashToneEnum::DANGER, $message);
        }

        return $response;
    }


    private function handleRemoveEmail() : ResponseInterface
    {
        EmailSettingsStore::create()->delete();
        $context = ['admin_id' => (string) SignedInAdmin::getFromRequest($this->m_request)->getId()];
        SiteSpecific::getLogger()->info("Removed the saved email settings.", $context);

        $message = SiteSpecific::getConfig()->hasEmailSettings()
            ? "Removed the saved email settings, so the environment's are used."
            : "Removed the email settings, so the site no longer sends email.";

        return $this->createRedirectWithFlash("/settings", FlashToneEnum::SUCCESS, $message);
    }


    private function createSettingsPageResponse(
        EmailSettingsSourceEnum $source,
        EmailSettingsFormValues $values,
        string $error,
        HttpCode $httpCode
    ) : ResponseInterface
    {
        $admin = SignedInAdmin::getFromRequest($this->m_request);
        $testAddress = $admin->hasEmailAddress() ? $admin->getEmailAddress()->toString() : "";
        $page = new ViewSettingsPage($source, $values, $testAddress, $error);
        return $this->createPageResponse($page, SiteSection::SETTINGS->getLabel(), $httpCode);
    }
}
