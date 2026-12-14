<?php

/*
 * The web interface's page and forms for administrators: listing them, adding one, deleting one, and changing your
 * own password. An administrator can't delete themselves, so there's always at least one left.
 */

use Programster\Http\HttpCode;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

final class AdminsController extends AbstractSlimController
{
    public static function registerRoutes(App $app) : void
    {
        $listAdmins = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleListPage();
        };

        $addAdmin = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleAdd();
        };

        $deleteAdmin = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleDelete();
        };

        $changePassword = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleChangePassword();
        };

        $app->get('/admins', $listAdmins);
        $app->post('/admins', $addAdmin);
        $app->post('/admins/{id:' . self::UUID_PATTERN . '}/delete', $deleteAdmin);
        $app->post('/admins/password', $changePassword);
    }


    private function handleListPage() : ResponseInterface
    {
        return $this->createAdminsPageResponse("", HttpCode::OK);
    }


    private function handleAdd() : ResponseInterface
    {
        $body = $this->readBody();

        try
        {
            $username = new AdminUsername(self::readTextField($body, 'username'));
            $password = new NewAdminPassword(is_string($body['password'] ?? null) ? $body['password'] : "");
            $account = AdminAccountRecord::createNew($username, $password);
            $this->log("Added the administrator {$account->getUsername()}.", $account);
            $message = "Added {$account->getUsername()}.";
            $response = $this->createRedirectWithFlash("/admins", FlashToneEnum::SUCCESS, $message);
        }
        catch (InvalidArgumentException $exception)
        {
            $response = $this->createAdminsPageResponse($exception->getMessage(), HttpCode::BAD_REQUEST);
        }
        catch (ExceptionConflict $exception)
        {
            $response = $this->createAdminsPageResponse($exception->getMessage(), $exception->getHttpCode());
        }

        return $response;
    }


    /**
     * @throws ExceptionNotFound - if there's no such administrator.
     */
    private function handleDelete() : ResponseInterface
    {
        $account = self::loadExisting(
            AdminAccountTable::getInstance(),
            $this->getStringArg('id'),
            "That administrator does not exist. They may have been deleted already.",
            ErrorCodeEnum::NO_SUCH_ADMIN
        );

        if ($account->getId() === SignedInAdmin::getFromRequest($this->m_request)->getId())
        {
            $message = "You can't delete yourself. Ask another administrator to.";
            $response = $this->createAdminsPageResponse($message, HttpCode::CONFLICT);
        }
        else
        {
            $account->delete();
            $this->log("Deleted the administrator {$account->getUsername()}.", $account);
            $message = "Deleted {$account->getUsername()}.";
            $response = $this->createRedirectWithFlash("/admins", FlashToneEnum::SUCCESS, $message);
        }

        return $response;
    }


    private function handleChangePassword() : ResponseInterface
    {
        $body = $this->readBody();
        $admin = SignedInAdmin::getFromRequest($this->m_request);
        $currentPassword = is_string($body['current_password'] ?? null) ? $body['current_password'] : "";

        try
        {
            AdminAccountTable::getInstance()->loadUsingCredentials($admin->getUsername(), $currentPassword);
            $newPassword = is_string($body['new_password'] ?? null) ? $body['new_password'] : "";
            $admin->changePassword(new NewAdminPassword($newPassword));
            $this->log("{$admin->getUsername()} changed their password.", $admin);
            $response = $this->createRedirectWithFlash("/admins", FlashToneEnum::SUCCESS, "Changed your password.");
        }
        catch (ExceptionWrongCredentials)
        {
            $message = "Your current password isn't right, so it wasn't changed.";
            $response = $this->createAdminsPageResponse($message, HttpCode::BAD_REQUEST);
        }
        catch (InvalidArgumentException $exception)
        {
            $response = $this->createAdminsPageResponse($exception->getMessage(), HttpCode::BAD_REQUEST);
        }

        return $response;
    }


    private function createAdminsPageResponse(string $error, HttpCode $httpCode) : ResponseInterface
    {
        $admins = AdminAccountTable::getInstance()->loadAllByUsername();
        $page = new ViewAdminsPage($admins, SignedInAdmin::getFromRequest($this->m_request), $error);
        return $this->createPageResponse($page, "Administrators", $httpCode);
    }


    /**
     * Log a change to an administrator, with who made it.
     */
    private function log(string $message, AdminAccountRecord $account) : void
    {
        $context = [
            'changed_admin_id' => (string) $account->getId(),
            'admin_id' => (string) SignedInAdmin::getFromRequest($this->m_request)->getId(),
        ];

        SiteSpecific::getLogger()->info($message, $context);
    }
}
