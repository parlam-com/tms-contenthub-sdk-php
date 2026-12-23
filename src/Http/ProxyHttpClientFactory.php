<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Http;

use Parlam\TMS\ContentHub\SDK\ProxySettings;
use Psr\Http\Client\ClientInterface;

/**
 * Builds a PSR-18 client that routes every request through an HTTP proxy.
 *
 * PSR-18 has no proxy setting, so this has to know the concrete client. It supports the two that
 * WordPress, Drupal and most PHP applications already ship with, in this order:
 *
 * 1. **Guzzle 7** (`guzzlehttp/guzzle`): `new GuzzleHttp\Client(['proxy' => $url])`.
 * 2. **Symfony HttpClient** (`symfony/http-client`): `new Psr18Client(HttpClient::create(['proxy' => $url]))`.
 *
 * In both, `$url` is {@see ProxySettings::toProxyUrl()}: the proxy URL with `user:password@` embedded
 * when credentials were given, which both clients turn into `Proxy-Authorization: Basic`. With any other
 * PSR-18 client, configure the proxy on it and pass it to the `ParlamTmsContentHubClient` constructor.
 *
 * Unlike .NET, PHP has no "default network credentials": a proxy without a login is used unauthenticated.
 */
final class ProxyHttpClientFactory
{
    private function __construct()
    {
    }

    /**
     * @throws \LogicException neither Guzzle 7 nor Symfony HttpClient is installed
     */
    public static function create(ProxySettings $proxy): ClientInterface
    {
        if (class_exists(\GuzzleHttp\Client::class)) {
            return new \GuzzleHttp\Client(self::guzzleOptions($proxy));
        }

        if (class_exists(\Symfony\Component\HttpClient\Psr18Client::class)
            && class_exists(\Symfony\Component\HttpClient\HttpClient::class)) {
            return new \Symfony\Component\HttpClient\Psr18Client(
                \Symfony\Component\HttpClient\HttpClient::create(self::symfonyOptions($proxy)),
            );
        }

        throw new \LogicException(
            'ParlamTmsContentHubClient::withProxy() needs guzzlehttp/guzzle (^7) or symfony/http-client to be '
            . 'installed. With any other PSR-18 client, configure the proxy on that client and pass it to the '
            . 'ParlamTmsContentHubClient constructor.',
        );
    }

    /**
     * The Guzzle request options this factory uses.
     *
     * @return array{proxy: string}
     */
    public static function guzzleOptions(ProxySettings $proxy): array
    {
        return ['proxy' => $proxy->toProxyUrl()];
    }

    /**
     * The Symfony HttpClient options this factory uses.
     *
     * @return array{proxy: string}
     */
    public static function symfonyOptions(ProxySettings $proxy): array
    {
        return ['proxy' => $proxy->toProxyUrl()];
    }
}
