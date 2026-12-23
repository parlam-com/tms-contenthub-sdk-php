<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK;

/**
 * HTTP proxy configuration for {@see ParlamTmsContentHubClient::withProxy()}: a corporate egress proxy,
 * unrelated to the Content Hub. It changes how the request leaves the caller's network, not who the
 * request is for or where it is addressed.
 *
 * PSR-18 has no notion of a proxy, so these settings are applied to the concrete client
 * {@see Http\ProxyHttpClientFactory} builds (Guzzle's `proxy` option, or Symfony HttpClient's `proxy`
 * option). When you bring your own PSR-18 client, configure the proxy on it instead;
 * {@see toProxyUrl()} gives the URL to pass.
 */
final class ProxySettings
{
    /**
     * @param string      $url      proxy URL, e.g. `http://proxy.corp:8080`
     * @param string|null $login    optional proxy username
     * @param string|null $password optional proxy password
     *
     * @throws \InvalidArgumentException the URL is empty
     */
    public function __construct(
        public readonly string $url,
        public readonly ?string $login = null,
        public readonly ?string $password = null,
    ) {
        if (trim($url) === '') {
            throw new \InvalidArgumentException('Proxy url is required.');
        }
    }

    /**
     * The proxy URL with the credentials, when there are any, embedded as `user:password@` (each part
     * percent-encoded), which is the form both Guzzle and Symfony HttpClient (and cURL's `CURLOPT_PROXY`)
     * accept. A URL typed without a scheme (`proxy.corp:8080`) is read as `http://`.
     */
    public function toProxyUrl(): string
    {
        $url = trim($this->url);
        if (!str_contains($url, '://')) {
            $url = 'http://' . $url;
        }

        if ($this->login === null || $this->login === '') {
            return $url;
        }

        [$scheme, $rest] = explode('://', $url, 2);
        // A URL that already carries credentials keeps only the explicit ones.
        $at = strrpos($rest, '@');
        if ($at !== false) {
            $rest = substr($rest, $at + 1);
        }

        $userInfo = rawurlencode($this->login);
        if ($this->password !== null && $this->password !== '') {
            $userInfo .= ':' . rawurlencode($this->password);
        }

        return $scheme . '://' . $userInfo . '@' . $rest;
    }
}
