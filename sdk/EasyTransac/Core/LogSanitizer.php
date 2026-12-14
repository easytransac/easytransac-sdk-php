<?php

namespace EasyTransac\Core;

use EasyTransac\Entities\Entity;

/**
 * Removes sensitive data (card numbers, security codes, IBAN, secrets)
 * from any value before it is written to the debug log.
 *
 * Applied by Logger::write() on every message, so callers never have to
 * think about it. Rules:
 *  - known sensitive keys are masked, whatever their case and nesting level;
 *  - JSON strings are decoded, sanitized and re-encoded;
 *  - as a safety net, any 13 to 19 digit sequence passing the Luhn check
 *    found in free text is masked as a card number.
 *
 * @package EasyTransac\Core
 */
final class LogSanitizer
{
    /** Value fully replaced. */
    public const REDACTED = '[REDACTED]';

    /** Mask strategy: hide everything. */
    private const MASK_FULL = 'full';

    /** Mask strategy: keep the last 4 characters only. */
    private const MASK_LAST4 = 'last4';

    /**
     * Sensitive keys (lowercase, separators removed) and their mask strategy.
     *
     * @var array<string, string>
     */
    private const SENSITIVE_KEYS = [
        'cardnumber'     => self::MASK_LAST4,
        'pan'            => self::MASK_LAST4,
        'iban'           => self::MASK_LAST4,
        'virtualiban'    => self::MASK_LAST4,
        'accountnumber'  => self::MASK_LAST4,
        'cardcvv'        => self::MASK_FULL,
        'cvv'            => self::MASK_FULL,
        'cvc'            => self::MASK_FULL,
        'cardcvc'        => self::MASK_FULL,
        'cryptogram'     => self::MASK_FULL,
        'password'       => self::MASK_FULL,
        'apikey'         => self::MASK_FULL,
        'easytransacapikey' => self::MASK_FULL,
        'token'          => self::MASK_LAST4,
        'sessiontoken'   => self::MASK_LAST4,
        'alias'          => self::MASK_LAST4,
    ];

    /**
     * Sensitive "key=value" / "key: value" pairs in free text (query strings, messages).
     */
    private const TEXT_PAIR_PATTERN = '/\\b(card_?number|pan|iban|virtual_?iban|account_?number|'
        . 'card_?cvv|card_?cvc|cvv|cvc|cryptogram|password|'
        . 'api_?key|easytransac-api-key|session_?token|token|alias)("?\\s*[=:]\\s*"?)([^&\\s"\',;]+)/i';

    /** Maximum nesting depth walked before giving up on a value. */
    private const MAX_DEPTH = 32;

    private function __construct()
    {
    }

    /**
     * Returns a copy of $value safe to be written to a log.
     *
     * @param mixed $value Any value (scalar, array, object, JSON string).
     * @return mixed Sanitized value (arrays stay arrays, strings stay strings).
     */
    public static function sanitize($value)
    {
        return self::walk($value, 0);
    }

    /**
     * @param mixed $value
     * @param int   $depth
     * @return mixed
     */
    private static function walk($value, int $depth)
    {
        if ($depth > self::MAX_DEPTH) {
            return self::REDACTED;
        }

        if (is_array($value)) {
            $out = [];
            foreach ($value as $key => $item) {
                $strategy = is_string($key) ? self::strategyFor($key) : null;
                $out[$key] = $strategy !== null
                    ? self::mask($item, $strategy)
                    : self::walk($item, $depth + 1);
            }
            return $out;
        }

        if ($value instanceof Entity) {
            return self::walk($value->toArray(), $depth + 1);
        }

        if ($value instanceof \stdClass) {
            return self::walk(get_object_vars($value), $depth + 1);
        }

        if (is_object($value)) {
            // Unknown object: never dump its internals.
            return '[object ' . get_class($value) . ']';
        }

        if (is_string($value)) {
            return self::sanitizeString($value, $depth);
        }

        if (is_int($value) && $value > 0) {
            // A card number sent as a JSON number.
            $masked = self::maskCardNumbersInText((string) $value);
            return $masked === (string) $value ? $value : $masked;
        }

        return $value;
    }

    /**
     * Sanitizes a free text string, decoding it first if it is JSON.
     */
    private static function sanitizeString(string $value, int $depth): string
    {
        $trimmed = ltrim($value);
        if (strncmp($trimmed, "\xEF\xBB\xBF", 3) === 0) {
            // UTF-8 BOM: json_decode() would fail on it.
            $trimmed = ltrim(substr($trimmed, 3));
        }
        if ($trimmed !== '' && ($trimmed[0] === '{' || $trimmed[0] === '[')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                $encoded = json_encode(
                    self::walk($decoded, $depth + 1),
                    JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                );
                if ($encoded !== false) {
                    return $encoded;
                }
            }
        }

        return self::maskCardNumbersInText(self::maskSensitivePairsInText($value));
    }

    /**
     * Masks values of sensitive "key=value" pairs found in free text.
     */
    private static function maskSensitivePairsInText(string $text): string
    {
        $result = preg_replace_callback(
            self::TEXT_PAIR_PATTERN,
            static function (array $m): string {
                $strategy = self::strategyFor($m[1]) ?? self::MASK_FULL;
                return $m[1] . $m[2] . self::mask($m[3], $strategy);
            },
            $text
        );

        return $result === null ? $text : $result;
    }

    /**
     * Returns the mask strategy for a key, or null if it is not sensitive.
     */
    private static function strategyFor(string $key): ?string
    {
        $normalized = strtolower(str_replace(['_', '-', ' '], '', $key));

        return self::SENSITIVE_KEYS[$normalized] ?? null;
    }

    /**
     * @param mixed  $value
     * @param string $strategy
     * @return mixed
     */
    private static function mask($value, string $strategy)
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if (!is_scalar($value)) {
            return self::REDACTED;
        }

        if ($strategy === self::MASK_LAST4) {
            $str = preg_replace('/\s+/', '', (string) $value);
            if (strlen($str) > 8) {
                return str_repeat('*', strlen($str) - 4) . substr($str, -4);
            }
        }

        return self::REDACTED;
    }

    /**
     * Masks every 13-19 digit sequence (spaces or dashes allowed between
     * digits) that passes the Luhn check.
     */
    private static function maskCardNumbersInText(string $text): string
    {
        $result = preg_replace_callback(
            '/(?<![\d])\d(?:[ -]?\d){12,18}(?![\d])/',
            static function (array $m): string {
                $digits = preg_replace('/\D/', '', $m[0]);
                if (strlen($digits) < 13 || strlen($digits) > 19 || !self::passesLuhn($digits)) {
                    return $m[0];
                }
                return str_repeat('*', strlen($digits) - 4) . substr($digits, -4);
            },
            $text
        );

        return $result === null ? $text : $result;
    }

    /**
     * Luhn (mod 10) checksum.
     */
    private static function passesLuhn(string $digits): bool
    {
        $sum = 0;
        $double = false;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $d = (int) $digits[$i];
            if ($double) {
                $d *= 2;
                if ($d > 9) {
                    $d -= 9;
                }
            }
            $sum += $d;
            $double = !$double;
        }

        return $sum % 10 === 0;
    }
}
