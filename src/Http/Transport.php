<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Http;

use Parlam\TMS\ContentHub\SDK\Internal\Json;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubApiException;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubClient;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubCredentials;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorBody;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

/**
 * Builds, sends and reads every request of the SDK: one credential in one header, addressed at the zone
 * the token names, and every non-success answer turned into a {@see ParlamTmsContentHubApiException}.
 *
 * @internal
 */
final class Transport
{
    /**
     * The path Parlam's public API is served under, and therefore the path this SDK reaches it by through
     * the Hub: the hop is a one-to-one mirror and rewrites nothing. Relative, appended to a base URL that
     * always ends in a slash, so a path prefix in an overridden base URL is kept.
     */
    public const API_BASE_PATH = 'public-api/v1';

    /**
     * The authentication scheme. One scheme, one credential: nothing in this SDK sends a second header
     * that could stand in for the token.
     */
    private const AUTHENTICATION_SCHEME = 'Bearer';

    public function __construct(
        private readonly ParlamTmsContentHubCredentials $credentials,
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {
    }

    /**
     * @template T
     *
     * @param callable(mixed): T $map maps the decoded JSON body
     *
     * @return T
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function getJson(string $relativePath, callable $map): mixed
    {
        return $this->send($this->createRequest('GET', $relativePath), $map);
    }

    /**
     * Sends a JSON body and maps the JSON answer.
     *
     * @template T
     *
     * @param callable(mixed): T $map
     *
     * @return T
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function sendJson(string $method, string $relativePath, mixed $body, callable $map): mixed
    {
        return $this->send($this->createJsonRequest($method, $relativePath, $body), $map);
    }

    /**
     * Sends a JSON body to an operation that answers with no content.
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function sendJsonNoContent(string $method, string $relativePath, mixed $body): void
    {
        $this->dispatch($this->createJsonRequest($method, $relativePath, $body));
    }

    /**
     * Sends a request with no body at all to an operation that answers with no content.
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function sendEmpty(string $method, string $relativePath): void
    {
        $this->dispatch($this->createRequest($method, $relativePath));
    }

    /**
     * Posts a prepared multipart body and maps the JSON answer.
     *
     * @template T
     *
     * @param callable(mixed): T $map
     *
     * @return T
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function postMultipart(string $relativePath, StreamInterface $body, string $contentType, callable $map): mixed
    {
        $request = $this->createRequest('POST', $relativePath)
            ->withHeader('Content-Type', $contentType)
            ->withBody($body);

        $size = $body->getSize();
        if ($size !== null) {
            $request = $request->withHeader('Content-Length', (string) $size);
        }

        return $this->send($request, $map);
    }

    public function streamFactory(): StreamFactoryInterface
    {
        return $this->streamFactory;
    }

    private function createRequest(string $method, string $relativePath): RequestInterface
    {
        $url = $this->credentials->getBaseUrl() . self::API_BASE_PATH . '/' . ltrim($relativePath, '/');

        return $this->requestFactory->createRequest($method, $url)
            ->withHeader('Accept', 'application/json')
            ->withHeader('Authorization', self::AUTHENTICATION_SCHEME . ' ' . $this->credentials->getToken())
            ->withHeader('User-Agent', 'parlam-tms-contenthub-sdk-php/' . ParlamTmsContentHubClient::VERSION);
    }

    private function createJsonRequest(string $method, string $relativePath, mixed $body): RequestInterface
    {
        return $this->createRequest($method, $relativePath)
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withBody($this->streamFactory->createStream(Json::encode($body)));
    }

    /**
     * @template T
     *
     * @param callable(mixed): T $map
     *
     * @return T
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    private function send(RequestInterface $request, callable $map): mixed
    {
        $response = $this->dispatch($request);
        $status = $response->getStatusCode();
        $body = (string) $response->getBody();

        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

            return $map($decoded);
        } catch (\JsonException|\UnexpectedValueException $e) {
            throw new ParlamTmsContentHubApiException(
                $status,
                null,
                null,
                $body,
                sprintf(
                    'Parlam TMS Content Hub API returned %s with a body this SDK could not read: %s',
                    HttpStatus::describe($status),
                    $e->getMessage(),
                ),
                $e,
            );
        }
    }

    /**
     * Sends a request and returns the response when its status is 2xx.
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    private function dispatch(RequestInterface $request): ResponseInterface
    {
        $response = $this->httpClient->sendRequest($request);
        $status = $response->getStatusCode();

        if ($status < 200 || $status > 299) {
            throw self::failure($response);
        }

        return $response;
    }

    /**
     * Turns a non-success response into an exception carrying the status, the machine-readable code and
     * the specifics. The message is built from the status, then the code, then the body's own sentence;
     * the reason phrase is never consulted.
     */
    private static function failure(ResponseInterface $response): ParlamTmsContentHubApiException
    {
        $status = $response->getStatusCode();

        $body = null;
        try {
            $body = (string) $response->getBody();
        } catch (\Throwable) {
            // If reading the body fails, the status is still worth surfacing.
        }

        $parsed = ParlamTmsContentHubErrorBody::parse($body);

        // The code goes before the sentence: it is the part that does not change, and what an operator
        // reading a log line searches for. Parlam copies the code onto "message" as well, so it is not
        // repeated as "code: code".
        if ($parsed->code === null) {
            $explanation = $parsed->message;
        } elseif ($parsed->message === null || $parsed->message === $parsed->code) {
            $explanation = $parsed->code;
        } else {
            $explanation = $parsed->code . ': ' . $parsed->message;
        }

        $message = 'Parlam TMS Content Hub API request failed: ' . HttpStatus::describe($status);
        if ($explanation !== null) {
            $message .= ' — ' . $explanation;
        }

        return new ParlamTmsContentHubApiException($status, $parsed->code, $parsed->details, $body, $message);
    }
}
