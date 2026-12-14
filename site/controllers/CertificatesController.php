<?php

/*
 * The web interface's pages and forms for certificate bundles: listing them, adding one, inspecting one, replacing
 * its contents, renaming it, deleting it, and choosing which auth tokens can use it.
 */

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

final class CertificatesController extends AbstractSlimController
{
    public static function registerRoutes(App $app) : void
    {
        $listBundles = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleListPage();
        };

        $showNewForm = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleNewPage();
        };

        $createBundle = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleCreate();
        };

        $showBundle = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleBundlePage();
        };

        $showReplaceForm = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleReplacePage();
        };

        $replaceContents = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleReplace();
        };

        $renameBundle = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleRename();
        };

        $deleteBundle = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleDelete();
        };

        $assignToken = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleAssignToken();
        };

        $removeToken = function (ServerRequestInterface $request, ResponseInterface $response, array $args) {
            return (new self($request, $response, $args))->handleRemoveToken();
        };

        $bundlePath = '/certificates/{id:' . self::UUID_PATTERN . '}';
        $app->get('/certificates', $listBundles);
        $app->get('/certificates/new', $showNewForm);
        $app->post('/certificates', $createBundle);
        $app->get($bundlePath, $showBundle);
        $app->get("{$bundlePath}/replace", $showReplaceForm);
        $app->post("{$bundlePath}/replace", $replaceContents);
        $app->post("{$bundlePath}/rename", $renameBundle);
        $app->post("{$bundlePath}/delete", $deleteBundle);
        $app->post("{$bundlePath}/tokens", $assignToken);
        $app->post("{$bundlePath}/tokens/{tokenId:" . self::UUID_PATTERN . "}/remove", $removeToken);
    }


    private function handleListPage() : ResponseInterface
    {
        $overviews = CertificateBundleTable::getInstance()->loadAllOverviews();
        return $this->createPageResponse(new ViewCertificatesPage($overviews, time()), "Certificates");
    }


    private function handleNewPage() : ResponseInterface
    {
        $page = new ViewNewCertificatePage(CertificateFormValues::createEmpty(), "");
        return $this->createPageResponse($page, "Add a certificate bundle");
    }


    private function handleCreate() : ResponseInterface
    {
        $body = $this->readBody();
        $values = CertificateFormValues::createFromFormBody($body);

        try
        {
            $id = trim($values->getId());
            $contents = self::readCheckedContents($body);
            $bundleId = ($id === "") ? CertificateBundleTable::getInstance()->generateId() : $id;
            $bundle = CertificateBundleRecord::createNew($bundleId, $values->getName(), $contents);
            $this->log("Added the certificate bundle \"{$bundle->getName()}\".", $bundle);
            $path = "/certificates/" . (string) $bundle->getId();
            $response = $this->createRedirectWithFlash($path, FlashToneEnum::SUCCESS, "Added {$bundle->getName()}.");
        }
        catch (ExceptionInvalidRequest | ExceptionConflict $exception)
        {
            $page = new ViewNewCertificatePage($values, $exception->getMessage());
            $response = $this->createPageResponse($page, "Add a certificate bundle", $exception->getHttpCode());
        }

        return $response;
    }


    private function handleBundlePage() : ResponseInterface
    {
        $bundle = $this->loadBundle();
        $bundleId = (string) $bundle->getId();
        $tokenTable = AuthTokenTable::getInstance();
        $assignedTokens = $tokenTable->loadAssignedToBundle($bundleId);
        $assignedIds = [];

        foreach ($assignedTokens as $token)
        {
            $assignedIds[] = (string) $token->getId();
        }

        $isAssignable = function (AuthTokenRecord $token) use ($assignedIds) : bool {
            return (
                   $token->getLevel()->isLimitedToAssignments()
                && !in_array((string) $token->getId(), $assignedIds, true)
            );
        };

        try
        {
            $detailsPanel = new ViewCertificateDetailsPartial(
                CertificateDetails::createFromContents($bundle->getContents()),
                time()
            );
        }
        catch (ExceptionInvalidRequest $exception)
        {
            $detailsPanel = new ViewUnreadableCertificatePartial($exception->getMessage());
        }

        $assignableTokens = $tokenTable->loadAllByName()->filter($isAssignable);
        $page = new ViewCertificatePage($bundle, $detailsPanel, $assignedTokens, $assignableTokens);
        return $this->createPageResponse($page, $bundle->getName());
    }


    private function handleReplacePage() : ResponseInterface
    {
        $bundle = $this->loadBundle();
        $page = new ViewReplaceCertificatePage($bundle, CertificateFormValues::createEmpty(), "");
        return $this->createPageResponse($page, "Replace " . $bundle->getName());
    }


    private function handleReplace() : ResponseInterface
    {
        $bundle = $this->loadBundle();
        $body = $this->readBody();

        try
        {
            $bundle->replaceContents(self::readCheckedContents($body));
            $this->log("Replaced the contents of the certificate bundle \"{$bundle->getName()}\".", $bundle);
            $message = "Replaced the contents of {$bundle->getName()}.";
            $response = $this->createRedirectWithFlash($this->getBundlePath(), FlashToneEnum::SUCCESS, $message);
        }
        catch (ExceptionInvalidRequest $exception)
        {
            $values = CertificateFormValues::createFromFormBody($body);
            $page = new ViewReplaceCertificatePage($bundle, $values, $exception->getMessage());
            $response = $this->createPageResponse($page, "Replace " . $bundle->getName(), $exception->getHttpCode());
        }

        return $response;
    }


    private function handleRename() : ResponseInterface
    {
        $bundle = $this->loadBundle();
        $oldName = $bundle->getName();

        try
        {
            $bundle->rename(self::readTextField($this->readBody(), 'name'));
            $this->log("Renamed the certificate bundle \"{$oldName}\" to \"{$bundle->getName()}\".", $bundle);
            $message = "Renamed it to {$bundle->getName()}.";
            $response = $this->createRedirectWithFlash($this->getBundlePath(), FlashToneEnum::SUCCESS, $message);
        }
        catch (ExceptionInvalidRequest $exception)
        {
            $message = $exception->getMessage();
            $response = $this->createRedirectWithFlash($this->getBundlePath(), FlashToneEnum::DANGER, $message);
        }

        return $response;
    }


    private function handleDelete() : ResponseInterface
    {
        $bundle = $this->loadBundle();
        $bundle->delete();
        $this->log("Deleted the certificate bundle \"{$bundle->getName()}\".", $bundle);
        return $this->createRedirectWithFlash("/certificates", FlashToneEnum::SUCCESS, "Deleted {$bundle->getName()}.");
    }


    private function handleAssignToken() : ResponseInterface
    {
        $bundle = $this->loadBundle();

        $token = self::loadExisting(
            AuthTokenTable::getInstance(),
            self::readTextField($this->readBody(), 'token_id'),
            "That auth token does not exist. It may have been revoked.",
            ErrorCodeEnum::NO_SUCH_AUTH_TOKEN
        );

        try
        {
            AuthTokenAssignmentRecord::createAssignment($token, $bundle);
            $this->log("Gave the certificate bundle \"{$bundle->getName()}\" to \"{$token->getName()}\".", $bundle);
            $message = "{$token->getName()} can now use it.";
            $response = $this->createRedirectWithFlash($this->getBundlePath(), FlashToneEnum::SUCCESS, $message);
        }
        catch (ExceptionInvalidRequest | ExceptionConflict $exception)
        {
            $message = $exception->getMessage();
            $response = $this->createRedirectWithFlash($this->getBundlePath(), FlashToneEnum::DANGER, $message);
        }

        return $response;
    }


    private function handleRemoveToken() : ResponseInterface
    {
        $bundle = $this->loadBundle();
        $tokenId = $this->getStringArg('tokenId');
        AuthTokenAssignmentTable::getInstance()->unassign($tokenId, (string) $bundle->getId());
        $this->log("Took the certificate bundle \"{$bundle->getName()}\" away from a token.", $bundle, $tokenId);
        $message = "That token can no longer use it.";
        return $this->createRedirectWithFlash($this->getBundlePath(), FlashToneEnum::SUCCESS, $message);
    }


    /**
     * @throws ExceptionNotFound - if there's no bundle with the route's ID.
     */
    private function loadBundle() : CertificateBundleRecord
    {
        return self::loadExisting(
            CertificateBundleTable::getInstance(),
            $this->getStringArg('id'),
            "That certificate bundle does not exist. It may have been deleted.",
            ErrorCodeEnum::NO_SUCH_CERTIFICATE_BUNDLE
        );
    }


    private function getBundlePath() : string
    {
        return "/certificates/" . $this->getStringArg('id');
    }


    /**
     * Log a change to a bundle, with who made it.
     */
    private function log(string $message, CertificateBundleRecord $bundle, string $tokenId = "") : void
    {
        $context = [
            'certificate_bundle_id' => (string) $bundle->getId(),
            'admin_id' => (string) SignedInAdmin::getFromRequest($this->m_request)->getId(),
        ];

        if ($tokenId !== "")
        {
            $context['token_id'] = $tokenId;
        }

        SiteSpecific::getLogger()->info($message, $context);
    }


    /**
     * Read a form's PEM fields, checked.
     * @param array<mixed> $body - the form's fields.
     * @throws ExceptionInvalidRequest - if the certificate can't be read, or the key doesn't belong to it.
     */
    private static function readCheckedContents(array $body) : CertificateContents
    {
        $read = function (string $name) use ($body) : string {
            $value = $body[$name] ?? "";
            return is_string($value) ? $value : "";
        };

        $privateKey = $read('private_key');
        return CertificateContents::createChecked($read('cert'), $read('chain'), $read('fullchain'), $privateKey);
    }
}
