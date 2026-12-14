<?php

/*
 * A controller handles one request: each route creates one, and calls the method that handles it. Refer to
 * "Slim3 - Simplifying Routing At Scale": https://blog.programster.org/slim3-simplifying-routing-at-scale
 */

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Programster\AbstractView\AbstractView;
use Programster\Http\HttpCode;
use Programster\PgsqlObjects\AbstractRecord;
use Programster\PgsqlObjects\AbstractTable;
use Programster\PgsqlObjects\Exceptions\ExceptionInvalidId;
use Programster\PgsqlObjects\Exceptions\ExceptionNoSuchIdException;
use Slim\App;
use Slim\Exception\HttpNotFoundException;

abstract class AbstractSlimController
{
    # A UUID, for matching IDs in routes, e.g. "/api/certs/{id:" . self::UUID_PATTERN . "}".
    protected const string UUID_PATTERN =
        '[0-9A-Fa-f]{8}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{12}';

    protected readonly ServerRequestInterface $m_request;
    protected readonly ResponseInterface $m_response;

    /** @var array<mixed> - the route's arguments, e.g. ['id' => '9e0f98bb-...'], read with getStringArg(). */
    protected readonly array $m_args;


    /**
     * @param ServerRequestInterface $request - the request being handled.
     * @param ResponseInterface $response - the response to build on.
     * @param array<mixed> $args - the route's arguments, as Slim gives them.
     */
    public function __construct(ServerRequestInterface $request, ResponseInterface $response, array $args)
    {
        $this->m_request = $request;
        $this->m_response = $response;
        $this->m_args = $args;
    }


    /**
     * Register the controller's routes: its pages and the forms they send, or its API endpoints.
     * @param App<\Psr\Container\ContainerInterface|null> $app
     */
    abstract public static function registerRoutes(App $app) : void;


    /**
     * Create the response for a full page of the web interface, in the site's shell, with the signed-in
     * administrator's sidebar, and the message from the last form, if there is one.
     *
     * @param AbstractView $page - the page.
     *
     * @param string $title - its title, for the browser tab.
     *
     * @param HttpCode $httpCode - the status, e.g. BAD_REQUEST for a form shown again with an error. Defaults to OK.
     *
     * @return ResponseInterface
     */
    protected function createPageResponse(
        AbstractView $page,
        string $title,
        HttpCode $httpCode = HttpCode::OK
    ) : ResponseInterface
    {
        $shell = new ViewTemplateHtmlShell(
            $page,
            $title,
            $this->m_request->getUri()->getPath(),
            SignedInAdmin::getFromRequest($this->m_request),
            AdminSession::takeFlash($this->m_request)
        );

        return SlimLib::createHtmlResponse($this->m_response, $shell, $httpCode);
    }


    /**
     * Send the browser on to a page after a form has done what it was sent for, with a message to show there once,
     * so reloading the page it lands on doesn't send the form again.
     */
    protected function createRedirectWithFlash(string $path, FlashToneEnum $tone, string $message) : ResponseInterface
    {
        AdminSession::setFlash($this->m_request, new FlashMessage($tone, $message));
        return SlimLib::createRedirectResponse($this->m_response, $path);
    }


    /**
     * Read a route argument, e.g. an ID matched by "{id:" . self::UUID_PATTERN . "}".
     * @throws HttpNotFoundException - if the route has no such argument, as no page or endpoint exists for it.
     */
    protected function getStringArg(string $name) : string
    {
        $value = $this->m_args[$name] ?? null;

        if (!is_string($value))
        {
            throw new HttpNotFoundException($this->m_request);
        }

        return $value;
    }


    /**
     * Read the request's body, as an API request's JSON object, or a form's fields.
     * @return array<mixed> - its fields.
     * @throws ExceptionInvalidRequest - if it has no body that could be read, e.g. JSON that isn't an object.
     */
    protected function readBody() : array
    {
        $body = $this->m_request->getParsedBody();

        if ($body === null)
        {
            $body = [];
        }

        if (!is_array($body) || (count($body) > 0 && array_is_list($body)))
        {
            $message = "The request's body must be a JSON object.";
            throw new ExceptionInvalidRequest($message, ErrorCodeEnum::INVALID_JSON);
        }

        return $body;
    }


    /**
     * Read one text field of the request's body, with spaces around it removed.
     * @param array<mixed> $body - the body, from readBody().
     * @param string $name - the field's name.
     * @return string - its value, or "" if it's missing.
     * @throws ExceptionInvalidRequest - if it isn't text, e.g. a number or a list.
     */
    protected static function readTextField(array $body, string $name) : string
    {
        $value = $body[$name] ?? "";

        if (!is_string($value))
        {
            throw new ExceptionInvalidRequest("The {$name} field must be text.", ErrorCodeEnum::INVALID_FIELD);
        }

        return trim($value);
    }


    /**
     * Read the fields a request's body must have.
     *
     * @param array<mixed> $body - the body, from readBody().
     *
     * @param string ...$names - the fields' names.
     *
     * @return array<string, mixed> - each field's value, by name.
     *
     * @throws ExceptionInvalidRequest - if any are missing, naming them all.
     */
    protected static function readRequiredFields(array $body, string ...$names) : array
    {
        $missingNames = array_values(array_diff($names, array_keys($body)));

        if (count($missingNames) > 0)
        {
            $message = "Missing required fields: " . implode(", ", $missingNames);
            throw new ExceptionInvalidRequest($message, ErrorCodeEnum::MISSING_FIELDS);
        }

        $fields = [];

        foreach ($names as $name)
        {
            $fields[$name] = $body[$name];
        }

        return $fields;
    }


    /**
     * Load a record that a request refers to by its ID.
     *
     * @template T of AbstractRecord
     *
     * @param AbstractTable<T> $table - the table it's in.
     *
     * @param string $id - its ID.
     *
     * @param string $message - what to say if there's no such record, e.g. "That certificate bundle does not exist."
     *
     * @param ErrorCodeEnum $errorCode - the error code to give if there's no such record.
     *
     * @return T
     *
     * @throws ExceptionNotFound - if there's no record with that ID, or it isn't one of the table's IDs.
     */
    protected static function loadExisting(
        AbstractTable $table,
        string $id,
        string $message,
        ErrorCodeEnum $errorCode
    ) : AbstractRecord
    {
        try
        {
            $record = $table->load($id);
        }
        catch (ExceptionNoSuchIdException | ExceptionInvalidId)
        {
            throw new ExceptionNotFound($message, $errorCode);
        }

        return $record;
    }
}
