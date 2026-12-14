<?php

/*
 * Handles the exceptions that a route doesn't, and logs them: a refused request (4xx) as a notice, and anything else
 * (5xx) as an error, with the method, path and exception. The API's endpoints (/api/...) get a JSON error response,
 * shaped like { "error": { "message": "...", "code": -1 } }. Pages get a page saying why a request was refused, or
 * Slim's own error page for anything else.
 */

use Programster\Http\HttpCode;
use Programster\PgsqlObjects\Exceptions\ExceptionNoSuchIdException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpException;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
use Slim\Interfaces\ErrorHandlerInterface;

final readonly class SiteErrorHandler implements ErrorHandlerInterface
{
    private ErrorHandlerInterface $m_pageErrorHandler;
    private ResponseFactoryInterface $m_responseFactory;


    /**
     * @param ErrorHandlerInterface $pageErrorHandler - the handler for pages that aren't part of the API, e.g.
     * Slim's own, from ErrorMiddleware::getDefaultErrorHandler().
     *
     * @param ResponseFactoryInterface $responseFactory - creates the error responses.
     */
    public function __construct(ErrorHandlerInterface $pageErrorHandler, ResponseFactoryInterface $responseFactory)
    {
        $this->m_pageErrorHandler = $pageErrorHandler;
        $this->m_responseFactory = $responseFactory;
    }


    public function __invoke(
        ServerRequestInterface $request,
        Throwable $exception,
        bool $displayErrorDetails,
        bool $logErrors,
        bool $logErrorDetails
    ) : ResponseInterface
    {
        if (str_starts_with($request->getUri()->getPath(), '/api/'))
        {
            $response = $this->createApiErrorResponse($request, $exception);
        }
        elseif ($exception instanceof AbstractRequestException)
        {
            self::log($request, $exception, true);
            $response = $this->createRefusedPageResponse($request, $exception);
        }
        else
        {
            $isRefused = ($exception instanceof HttpException && $exception->getCode() < 500);
            self::log($request, $exception, $isRefused);
            $handlePageError = $this->m_pageErrorHandler;

            # Slim's handler doesn't log it again, as it's been logged above.
            $response = $handlePageError($request, $exception, $displayErrorDetails, false, false);
        }

        return $response;
    }


    private function createApiErrorResponse(ServerRequestInterface $request, Throwable $exception) : ResponseInterface
    {
        if ($exception instanceof AbstractRequestException)
        {
            $message = $exception->getMessage();
            $errorCode = $exception->getErrorCode();
            $httpCode = $exception->getHttpCode();
        }
        elseif ($exception instanceof HttpNotFoundException)
        {
            $message = "That route does not exist.";
            $errorCode = ErrorCodeEnum::NO_SUCH_ENDPOINT;
            $httpCode = HttpCode::NOT_FOUND;
        }
        elseif ($exception instanceof HttpMethodNotAllowedException)
        {
            $message = "That endpoint doesn't accept " . $exception->getRequest()->getMethod() . " requests.";
            $errorCode = ErrorCodeEnum::METHOD_NOT_ALLOWED;
            $httpCode = HttpCode::METHOD_NOT_ALLOWED;
        }
        else
        {
            $message = "Whoops! Something went wrong. Please try again or contact support.";
            $errorCode = ErrorCodeEnum::UNKNOWN;
            $httpCode = HttpCode::INTERNAL_SERVER_ERROR;
        }

        self::log($request, $exception, $httpCode->value < 500);
        $response = $this->m_responseFactory->createResponse();
        return SlimLib::createJsonErrorResponse($response, $message, $errorCode, $httpCode);
    }


    /**
     * A page saying why a request was refused, e.g. a form sent from another site, or a bundle that's been deleted.
     * It has the site's sidebar if the browser is signed in, as there's somewhere to go from it then.
     */
    private function createRefusedPageResponse(
        ServerRequestInterface $request,
        AbstractRequestException $exception
    ) : ResponseInterface
    {
        $title = match ($exception->getHttpCode()) {
            HttpCode::NOT_FOUND => "Not found",
            HttpCode::FORBIDDEN => "Not allowed",
            default => "Couldn't do that",
        };

        $errorPage = new ViewErrorPage($title, $exception->getMessage());
        $page = new ViewSignedOutShell($errorPage, $title);

        # The request the error handler is given is the one from before RequireSignInMiddleware, so the administrator is
        # loaded again.
        if (AdminSession::isSignedIn($request))
        {
            try
            {
                $admin = AdminAccountTable::getInstance()->load(AdminSession::getAdminId($request));
                $path = $request->getUri()->getPath();
                $page = new ViewTemplateHtmlShell($errorPage, $title, $path, $admin, new FlashMessageCollection());
            }
            catch (ExceptionNoSuchIdException)
            {
                AdminSession::signOut($request);
            }
        }

        $emptyResponse = $this->m_responseFactory->createResponse();
        return SlimLib::createHtmlResponse($emptyResponse, $page, $exception->getHttpCode());
    }


    /**
     * Log an exception with the request it came from. The logger stores the exception in full, with its trace.
     * @param bool $isRefused - whether the request was refused (a 4xx), rather than failing (a 5xx).
     */
    private static function log(ServerRequestInterface $request, Throwable $exception, bool $isRefused) : void
    {
        $context = [
            'method' => $request->getMethod(),
            'path' => $request->getUri()->getPath(),
            'exception' => $exception,
        ];

        if ($isRefused)
        {
            SiteSpecific::getLogger()->notice("Request refused: " . $exception->getMessage(), $context);
        }
        else
        {
            SiteSpecific::getLogger()->error("Request failed: " . $exception->getMessage(), $context);
        }
    }
}
