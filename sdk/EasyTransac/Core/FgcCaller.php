<?php

namespace EasyTransac\Core;

/**
 * Makes HTTP requests using file_get_contents.
 * Fallback implementation of ICaller when cURL is unavailable.
 *
 * @package EasyTransac\Core
 */
class FgcCaller implements ICaller
{
    /** @var int|null Timeout in seconds */
    protected $timeout = null;

    /** @var array HTTP headers */
    protected $headers = [];

    /** @var string|null Path to a PEM CA bundle used to verify the API certificate */
    protected $caBundle = null;

    public function __construct()
    {
        // No initialization needed
    }

    /**
     * Sets custom HTTP headers.
     *
     * @param $headers
     */
    public function setHeaders($headers)
    {
        $this->headers = $headers;
    }

    /**
     * Retrieves the current HTTP headers.
     */
    public function getHeaders()
    {
        return $this->headers;
    }

    /**
     * Sets the timeout duration for HTTP requests.
     *
     * @param $second
     */
    public function setTimeout($second)
    {
        $this->timeout = $second;
    }

    /**
     * Checks if file_get_contents is available for HTTP requests.
     */
    public function isAvailable()
    {
        return function_exists('file_get_contents');
    }

    /**
     * Executes an HTTP POST request using file_get_contents.
     *
     * @param $url
     * @param $params
     * @return string
     * @throws \RuntimeException if the request fails
     */
    public function call($url, $params = [])
    {
        $opts = [
            'http' => [
                'method' => 'POST',
                // Never replay the API key / card data to a redirect target.
                'follow_location' => 0,
            ],
            'ssl' => $this->getSslOptions(),
        ];

        // Add headers
        if (!empty($this->headers)) {
            $headers = $this->headers;
            $headers[] = 'Content-type: application/x-www-form-urlencoded';
            $opts['http']['header'] = implode(PHP_EOL, $headers);
        }

        // Add POST data
        if (!empty($params)) {
            $opts['http']['content'] = http_build_query($params);
        }

        // Set timeout if specified
        if ($this->timeout !== null) {
            $opts['http']['timeout'] = $this->timeout;
        }

        $response = @file_get_contents($url, false, stream_context_create($opts));

        if ($response === false) {
            $message = 'The request has failed';
            $error = error_get_last();
            if ($error !== null && preg_match('/SSL|certificate|crypto/i', $error['message'])) {
                $message .= ': the TLS certificate of the EasyTransac API could not be verified.'
                    . ' Make sure the server has an up-to-date CA bundle (openssl.cafile in php.ini)'
                    . ' or provide one with Services::getInstance()->setCaBundle($path).';
            }
            throw new \RuntimeException($message);
        }

        return $response;
    }

    /**
     * This method always returns false as file_get_contents does not provide TLS version information.
     */
    public function isTLSv12Available()
    {
        return false;
    }

    /**
     * Adds additional headers to the current header list.
     *
     * @param $headers
     */
    public function addHeaders($headers)
    {
        $this->headers = array_merge($this->headers, $headers);
    }

    /**
     * TLS options of the stream context. Peer and host verification are
     * explicitly enabled (never rely on php.ini defaults) and TLS >= 1.2 is required.
     *
     * @return array<string, mixed>
     */
    protected function getSslOptions(): array
    {
        $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
            $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        }

        $options = [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'crypto_method' => $cryptoMethod,
        ];

        if ($this->caBundle !== null) {
            $options['cafile'] = $this->caBundle;
        }

        return $options;
    }

    /**
     * Sets a custom CA bundle (PEM file) used to verify the API certificate.
     *
     * @param string|null $path Absolute path to a readable PEM file, or null to use the system store.
     * @return $this
     * @throws \InvalidArgumentException If the file is not readable.
     */
    public function setCaBundle($path)
    {
        if ($path !== null && !is_readable($path)) {
            throw new \InvalidArgumentException(sprintf('CA bundle not readable: %s', $path));
        }

        $this->caBundle = $path;

        return $this;
    }

    /**
     * Returns the custom CA bundle path, if any.
     *
     * @return string|null
     */
    public function getCaBundle()
    {
        return $this->caBundle;
    }
}
