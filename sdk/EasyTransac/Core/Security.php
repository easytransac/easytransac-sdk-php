<?php

namespace EasyTransac\Core;

/**
 * Utility class providing security helpers for exchanges with the EasyTransac API.
 *
 * Used to generate a secure signature to verify the integrity and authenticity
 * of data received or sent.
 *
 * @package EasyTransac\Core
 */
class Security
{
    /**
     * Generates a SHA1 signature based on the request parameters and the API key.
     *
     * Mirrors the API algorithm: keys lowercased and sorted at every level,
     * signature field ignored at the top level, nested arrays/objects
     * flattened recursively, values joined with "$", API key appended.
     *
     * @param mixed  $params Data to sign (associative array, object, or raw string).
     * @param string $apiKey Private API key provided by EasyTransac.
     * @return string The computed SHA1 signature.
     */
    public static function getSignature($params, $apiKey): string
    {
        if (is_object($params)) {
            $params = (array) $params;
        }

        if (is_array($params)) {
            foreach (array_keys($params) as $name) {
                if (strcasecmp((string) $name, 'signature') === 0) {
                    unset($params[$name]);
                }
            }
            $chain = implode('$', self::flatten($params));
        } else {
            $chain = (string) $params;
        }

        return sha1($chain . '$' . $apiKey);
    }

    /**
     * Lowercases and sorts keys, then turns every value into a string,
     * nested arrays/objects being joined with "$" recursively.
     *
     * @param array $params
     * @return string[]
     */
    private static function flatten(array $params): array
    {
        $params = array_change_key_case($params, CASE_LOWER);
        ksort($params);

        $out = [];
        foreach ($params as $value) {
            if (is_object($value)) {
                $value = (array) $value;
            }
            $out[] = is_array($value) ? implode('$', self::flatten($value)) : (string) $value;
        }

        return $out;
    }

    /**
     * Checks a received signature against the expected one, in constant time
     * and with strict string comparison (no PHP type juggling).
     *
     * @param mixed  $params    Signed data (same input as getSignature()).
     * @param string $apiKey    Private API key provided by EasyTransac.
     * @param mixed  $signature Received signature.
     * @return bool True only if $signature is a string equal to the expected signature.
     */
    public static function verifySignature($params, $apiKey, $signature): bool
    {
        if (!is_string($signature) || $signature === '') {
            return false;
        }

        // getSignature() lowercases keys while entities read them case-sensitively:
        // payloads with case-colliding keys are ambiguous and therefore refused.
        if (self::hasCaseInsensitiveKeyCollision($params)) {
            return false;
        }

        return hash_equals(self::getSignature($params, $apiKey), $signature);
    }

    /**
     * Short, non-reversible fingerprint of an API key, safe to log:
     * lets support check which key was used without exposing it.
     *
     * @param string $apiKey
     * @return string 8 hexadecimal characters.
     */
    public static function keyFingerprint($apiKey): string
    {
        return substr(hash('sha256', (string) $apiKey), 0, 8);
    }

    /**
     * Tells whether the top-level keys of an array/object contain two keys
     * that only differ by case, e.g. "Status" and "status".
     *
     * Nested values are not checked: they carry free-form merchant data
     * (OptionalData) sent back as is by the API.
     *
     * @param mixed $params
     * @return bool
     */
    public static function hasCaseInsensitiveKeyCollision($params): bool
    {
        if (is_object($params)) {
            $params = (array) $params;
        }

        if (!is_array($params)) {
            return false;
        }

        $seen = [];
        foreach (array_keys($params) as $key) {
            $lower = strtolower((string) $key);
            if (isset($seen[$lower])) {
                return true;
            }
            $seen[$lower] = true;
        }

        return false;
    }
}
