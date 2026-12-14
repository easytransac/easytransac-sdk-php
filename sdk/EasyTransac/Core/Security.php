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
     * @param mixed  $params Data to sign (associative array, object, or raw string).
     * @param string $apiKey Private API key provided by EasyTransac.
     * @return string The computed SHA1 signature.
     */
    public static function getSignature($params, $apiKey): string
    {
        if (is_object($params)) {
            $params = (array) $params;
        }

        $signature = '';

        if (is_array($params)) {
            $params = array_change_key_case($params, CASE_LOWER);
            ksort($params);

            foreach ($params as $name => $value) {
                if (strcasecmp($name, 'signature') !== 0) {
                    if (is_object($value)) {
                        $value = (array) $value;
                    }

                    if (is_array($value)) {
                        $value = array_change_key_case($value, CASE_LOWER);
                        ksort($value);

                        foreach ($value as $v) {
                            $signature .= $v . '$';
                        }
                    } else {
                        $signature .= $value . '$';
                    }
                }
            }
        } else {
            $signature = (string) $params . '$';
        }

        $signature .= $apiKey;

        return sha1($signature);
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
     * Tells whether an array/object (or one of its nested arrays/objects)
     * holds two keys that only differ by case, e.g. "Status" and "status".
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
        foreach ($params as $key => $value) {
            $lower = strtolower((string) $key);
            if (isset($seen[$lower])) {
                return true;
            }
            $seen[$lower] = true;

            if ((is_array($value) || is_object($value)) && self::hasCaseInsensitiveKeyCollision($value)) {
                return true;
            }
        }

        return false;
    }
}
