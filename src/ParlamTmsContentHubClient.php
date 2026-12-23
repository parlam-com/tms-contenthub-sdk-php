<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK;

use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Parlam\TMS\ContentHub\SDK\Api\CatalogsApi;
use Parlam\TMS\ContentHub\SDK\Api\FilesApi;
use Parlam\TMS\ContentHub\SDK\Api\LanguageVersionsApi;
use Parlam\TMS\ContentHub\SDK\Api\ProjectsApi;
use Parlam\TMS\ContentHub\SDK\Http\ProxyHttpClientFactory;
use Parlam\TMS\ContentHub\SDK\Http\Transport;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Client for the Parlam TMS Content Hub public API.
 *
 * Authenticates with the **Content Hub token** issued for your profile: one secret, nothing else to
 * configure. It travels as `Authorization: Bearer hub_{zone}_{secret}`, and the address to call is derived
 * from the zone inside it (see {@see ParlamTmsContentHubCredentials}). All calls target the `/public-api/v1`
 * endpoints. Reuse a single instance for the lifetime of your application.
 *
 * **The far end is the Content Hub, not Parlam directly.** The Hub is the single bridge to Parlam: this
 * SDK reaches its `REST_API` connector, which relays the path, the method, the body and the status
 * unchanged. Nothing about the contract changes because of the hop.
 *
 * The operations are grouped as in the .NET SDK: {@see catalogs()}, {@see files()}, {@see projects()} and
 * {@see languageVersions()}. Typical flow: upload files, create a project, poll its status, retrieve the
 * translations, then confirm delivery. Any non-success answer throws {@see ParlamTmsContentHubApiException},
 * whose {@see ParlamTmsContentHubApiException::getErrorCode()} is the field to branch on; a transport failure
 * (DNS, TLS, timeout) surfaces as the PSR-18 client's own `Psr\Http\Client\ClientExceptionInterface`.
 *
 * **HTTP.** Any PSR-18 client works. With none given, one is found with `php-http/discovery` (Guzzle,
 * Symfony HttpClient, and others), together with PSR-17 request and stream factories.
 */
final class ParlamTmsContentHubClient
{
    /** The version of this SDK, sent in the `User-Agent` header. */
    public const VERSION = '1.0.0';

    private readonly CatalogsApi $catalogs;
    private readonly FilesApi $files;
    private readonly ProjectsApi $projects;
    private readonly LanguageVersionsApi $languageVersions;

    /**
     * Creates a client for the Parlam TMS Content Hub public API.
     *
     * @param ParlamTmsContentHubCredentials  $credentials    the Content Hub token, and the address it resolved to
     * @param ClientInterface|null         $httpClient     the PSR-18 client to send requests with; discovered when null
     * @param RequestFactoryInterface|null $requestFactory the PSR-17 request factory; discovered when null
     * @param StreamFactoryInterface|null  $streamFactory  the PSR-17 stream factory; discovered when null
     *
     * @throws \Http\Discovery\Exception\NotFoundException no PSR-18 client or PSR-17 factory was given and
     *                                                     none is installed
     */
    public function __construct(
        ParlamTmsContentHubCredentials $credentials,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        $transport = new Transport(
            $credentials,
            $httpClient ?? Psr18ClientDiscovery::find(),
            $requestFactory ?? Psr17FactoryDiscovery::findRequestFactory(),
            $streamFactory ?? Psr17FactoryDiscovery::findStreamFactory(),
        );

        $this->catalogs = new CatalogsApi($transport);
        $this->files = new FilesApi($transport);
        $this->projects = new ProjectsApi($transport);
        $this->languageVersions = new LanguageVersionsApi($transport);
    }

    /**
     * Creates a client that routes all requests through an HTTP proxy: a corporate egress proxy,
     * unrelated to the Content Hub.
     *
     * The proxy is applied to a Guzzle 7 or Symfony HttpClient instance built for the purpose (see
     * {@see ProxyHttpClientFactory}). With any other PSR-18 client, configure the proxy on it and use the
     * constructor instead.
     *
     * @param ParlamTmsContentHubCredentials  $credentials    the Content Hub token
     * @param ProxySettings                $proxy          proxy URL and optional credentials
     * @param RequestFactoryInterface|null $requestFactory the PSR-17 request factory; discovered when null
     * @param StreamFactoryInterface|null  $streamFactory  the PSR-17 stream factory; discovered when null
     *
     * @throws \LogicException neither Guzzle 7 nor Symfony HttpClient is installed
     */
    public static function withProxy(
        ParlamTmsContentHubCredentials $credentials,
        ProxySettings $proxy,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ): self {
        return new self($credentials, ProxyHttpClientFactory::create($proxy), $requestFactory, $streamFactory);
    }

    /** Workflows, languages, file filters, translators and due-date estimates. */
    public function catalogs(): CatalogsApi
    {
        return $this->catalogs;
    }

    /** Temporary file uploads, referenced when creating a project from files. */
    public function files(): FilesApi
    {
        return $this->files;
    }

    /** Project creation, listings, status, translations and edits. */
    public function projects(): ProjectsApi
    {
        return $this->projects;
    }

    /** Suspend, resume, confirm delivery of, or report a delivery error for one target language. */
    public function languageVersions(): LanguageVersionsApi
    {
        return $this->languageVersions;
    }
}
