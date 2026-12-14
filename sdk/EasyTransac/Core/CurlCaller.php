<?php

namespace EasyTransac\Core;

/**
 * Makes HTTP requests using cURL to interact with the EasyTransac API.
 * Implements ICaller.
 *
 * @package EasyTransac\Core
 */
class CurlCaller implements ICaller
{
    /** @var resource|\CurlHandle|null cURL handle */
    protected $curlInstance = null;

    /** @var int|null Timeout in seconds */
    protected $timeout = null;

    /** @var array HTTP headers */
    protected $headers = [];

    /** @var string|null Path to a PEM CA bundle used to verify the API certificate */
    protected $caBundle = null;

    /**
     * cURL error codes related to TLS / certificate verification.
     * 35 SSL_CONNECT_ERROR, 51 PEER_FAILED_VERIFICATION, 58 SSL_CERTPROBLEM,
     * 60 SSL_CACERT, 77 SSL_CACERT_BADFILE, 83 SSL_ISSUER_ERROR, 90 SSL_PINNEDPUBKEYNOTMATCH.
     */
    private const TLS_ERROR_CODES = [35, 51, 58, 60, 77, 83, 90];

    public function __construct()
    {
        // No initialization needed
    }

    public function __destruct()
    {
        $this->releaseCurl();
    }

    /**
     * Releases the cURL handle. curl_close() is a no-op since PHP 8.0 and
     * deprecated since PHP 8.5: dropping the reference is enough there.
     *
     * @return void
     */
    protected function releaseCurl()
    {
        if ($this->curlInstance !== null && PHP_VERSION_ID < 80000) {
            curl_close($this->curlInstance);
        }
        $this->curlInstance = null;
    }

    /**
     * Sets custom headers for the HTTP request.
     *
     * @param $headers
     * @return void
     */
    public function setHeaders($headers)
    {
        $this->headers = $headers;
    }

    /**
     * Gets the current list of headers.
     *
     * @return array
     */
    public function getHeaders()
    {
        return $this->headers;
    }

    /**
     * Sets the cURL timeout.
     *
     * @param $second Timeout in seconds
     * @return void
     */
    public function setTimeout($second)
    {
        $this->timeout = $second;
    }

    /**
     * Checks if cURL is available on the server.
     *
     * @return bool
     */
    public function isAvailable()
    {
        return function_exists('curl_init');
    }

    /**
     * Executes the HTTP call via cURL.
     *
     * @param $url
     * @param $params
     * @return string
     * @throws \RuntimeException On cURL error
     */
    public function call($url, $params = [])
    {
        if ($this->curlInstance === null) {
            $this->initCurl();
        }

        if (!empty($this->headers)) {
            curl_setopt($this->curlInstance, CURLOPT_HTTPHEADER, $this->headers);
        }

        if ($this->timeout !== null) {
            curl_setopt($this->curlInstance, CURLOPT_TIMEOUT, $this->timeout);
            curl_setopt($this->curlInstance, CURLOPT_CONNECTTIMEOUT, $this->timeout);
        }

        curl_setopt($this->curlInstance, CURLOPT_URL, $url);

        if (!empty($params)) {
            curl_setopt($this->curlInstance, CURLOPT_POSTFIELDS, http_build_query($params));
        }

        $response = curl_exec($this->curlInstance);

        if (($errno = curl_errno($this->curlInstance))) {
            $message = 'Curl error during request: ' . curl_error($this->curlInstance);
            if (in_array($errno, self::TLS_ERROR_CODES, true)) {
                $message .= '. The TLS certificate of the EasyTransac API could not be verified:'
                    . ' make sure the server has an up-to-date CA bundle (curl.cainfo / openssl.cafile'
                    . ' in php.ini) or provide one with Services::getInstance()->setCaBundle($path).';
            }
            throw new \RuntimeException($message, $errno);
        }

        return (string) $response;
    }

    /**
     * Initializes cURL with default options for EasyTransac API.
     *
     * @return void
     */
    protected function initCurl()
    {
        $this->curlInstance = curl_init();

        curl_setopt_array($this->curlInstance, $this->getDefaultOptions());
    }

    /**
     * Default cURL options. TLS peer and host verification are always on:
     * the API key and card data travel through this channel.
     *
     * @return array<int, mixed>
     */
    protected function getDefaultOptions(): array
    {
        $options = [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        if (defined('CURL_SSLVERSION_TLSv1_2')) {
            // TLS 1.2 minimum (libcurl >= 7.54 also allows TLS 1.3; older libcurl pins TLS 1.2).
            $options[CURLOPT_SSLVERSION] = CURL_SSLVERSION_TLSv1_2;
        }

        if ($this->caBundle !== null) {
            $options[CURLOPT_CAINFO] = $this->caBundle;
        }

        return $options;
    }

    /**
     * Sets a custom CA bundle (PEM file) used to verify the API certificate.
     * Useful on hosts whose system CA store is missing or outdated.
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

        if ($path === $this->caBundle) {
            return $this;
        }

        $this->caBundle = $path;

        // Force a fresh handle so the new option is applied.
        $this->releaseCurl();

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

    /**
     * Checks if TLS v1.2 is supported by the cURL build.
     *
     * @return bool
     */
    public function isTLSv12Available()
    {
        return defined('CURL_SSLVERSION_TLSv1_2');
    }

    /**
     * Adds additional headers to the current header set.
     *
     * @param $headers
     * @return void
     */
    public function addHeaders($headers)
    {
        $this->headers = array_merge($this->headers, $headers);
    }
}
