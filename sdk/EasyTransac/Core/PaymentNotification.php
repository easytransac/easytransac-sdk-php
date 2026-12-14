<?php

namespace EasyTransac\Core;

use EasyTransac\Entities\Notification;
use RuntimeException;

/**
 * Handles validation and parsing of a payment notification.
 *
 * @package EasyTransac\Core
 */
class PaymentNotification
{
    /**
     * Processes a payment notification and returns a Notification entity if valid.
     *
     * @param mixed  $data   Received payload (defaults to $_POST when empty).
     * @param string $apiKey API key used to verify the signature.
     * @return Notification
     *
     * @throws RuntimeException If required fields are missing or the signature is invalid.
     */
    public static function getContent($data, $apiKey): Notification
    {
        self::requireApiKey($apiKey);

        if (empty($data)) {
            $data = $_POST;
        }

        if (empty($data)) {
            throw new RuntimeException('$data is empty');
        }

        if (!self::checkRequiredFields($data)) {
            throw new RuntimeException('Missing required fields');
        }

        $notif = new Notification();
        $notif->hydrate(json_decode(json_encode($data)));

        if (!Security::verifySignature($data, (string) $apiKey, $notif->getSignature())) {
            Logger::getInstance()->write('Signature diff failed');
            Logger::getInstance()->write('Notification: ');
            Logger::getInstance()->write($data);
            Logger::getInstance()->write('Used API key fingerprint: ' . Security::keyFingerprint((string) $apiKey));
            throw new RuntimeException('The signature is incorrect', 12);
        }

        return $notif;
    }

    /**
     * Reads and validates a version 2 push notification: JSON body signed
     * with HMAC-SHA256 (API key as secret) in the X-Signature header.
     *
     * @param string $rawBody   Raw request body, e.g. file_get_contents('php://input').
     * @param string $signature Value of the X-Signature header.
     * @param string $apiKey    Private API key provided by EasyTransac.
     * @return Notification
     * @throws RuntimeException Code 12 when the signature is incorrect.
     */
    public static function getContentV2($rawBody, $signature, $apiKey): Notification
    {
        self::requireApiKey($apiKey);
        $rawBody = (string) $rawBody;
        $expected = hash_hmac('sha256', $rawBody, (string) $apiKey);

        if (!is_string($signature) || !hash_equals($expected, strtolower(trim($signature)))) {
            Logger::getInstance()->write('Signature diff failed (v2 notification)');
            Logger::getInstance()->write($rawBody);
            throw new RuntimeException('The signature is incorrect', 12);
        }

        $data = json_decode($rawBody);
        if (!$data instanceof \stdClass) {
            throw new RuntimeException('$data is empty');
        }

        $notif = new Notification();
        $notif->hydrate($data);

        return $notif;
    }

    /**
     * Reads and validates the notification of the current HTTP request:
     * version 2 (X-Signature header), JSON body or form-encoded body (default).
     * Version 1 notifications (form or JSON) must carry Tid and Status
     * (transaction, page and refund notifications).
     *
     * @param string $apiKey Private API key provided by EasyTransac.
     * @return Notification
     * @throws RuntimeException When the notification is empty or its signature is incorrect.
     */
    public static function getContentFromGlobals($apiKey): Notification
    {
        $signature = $_SERVER['HTTP_X_SIGNATURE'] ?? null;
        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? ''));

        if ($signature !== null) {
            return self::getContentV2(static::readBody(), $signature, $apiKey);
        }

        if (strpos($contentType, 'application/json') !== false) {
            $data = json_decode(static::readBody(), true);
            return self::getContent(is_array($data) ? $data : [], $apiKey);
        }

        return self::getContent($_POST, $apiKey);
    }

    /**
     * @param mixed $apiKey
     * @throws RuntimeException If the API key is empty: anyone could sign with it.
     */
    private static function requireApiKey($apiKey): void
    {
        $isStringable = is_scalar($apiKey) || (is_object($apiKey) && method_exists($apiKey, '__toString'));
        if (!$isStringable || trim((string) $apiKey) === '') {
            throw new RuntimeException('API key not supplied');
        }
    }

    /**
     * @return string
     */
    protected static function readBody(): string
    {
        return (string) file_get_contents('php://input');
    }

    /**
     * Ensures the required fields for a notification are present.
     *
     * @param array $fields
     * @return bool
     */
    protected static function checkRequiredFields($fields): bool
    {
        $requiredFields = [
            'Tid',
            'Status',
            'Signature',
        ];

        foreach ($requiredFields as $key) {
            if (!isset($fields[$key])) {
                return false;
            }
        }

        return true;
    }
}
