# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [2.4.0] - 2026-12-14

### Added

- API functions: `AlternativePayment` (/payment/alternative), `CardPayoutPayment` (/payout/card),
  `BankPayoutPayment` (/payout/bank), `RebillUpdatePayment` (/payment/rebill/update), `SddList`
  (/payment/sdd/list), `AddIndividualUser` (/user/add/individual), `UserPayout` (/user/payout),
  `DeleteUser` (/user/delete), `UpdateUserLogo` (/user/logo, with `UserLogo::fromFile()`),
  `GetUserActivities` / `UpdateUserActivities` (/user/activity/get, /user/activity/update),
  `OnboardingInit` (/onboarding/init), with their entities and samples.
- `getItems()` on list responses: `PaymentHistoryResponse`, `PaymentRequestsHistoryResponse`,
  `PayoutsListResponse`, `Document` (kyc/find), `OperationsListResponse` (/user/operations, items are
  the new `Operation` entity), `BankAccount` (/payment/sdd/list).
- Every response field is kept: fields not described by an entity are readable with `getXxx()`
  (case-insensitive) and with `getResponseFields()`. They are never sent back in a request and
  `toArray()` is unchanged.
- Mapped fields are readable with `getXxx()` even when the entity has no explicit getter.
- `PaymentNotification::getContentV2()` for version 2 notifications (HMAC-SHA256 in `X-Signature`)
  and `PaymentNotification::getContentFromGlobals()` detecting form, JSON and version 2 notifications.
- `Cancellation::setTid()` / `getTid()`.

### Fixed

- List responses returned an empty entity.
- Refund, capture and operations responses lost most of their fields.
- `PaymentHistoryResponse`: `ClientIP` / `ClientIPCountry` were never filled.

### Changed

- `DebitPayment` calls `/payment/sdd/init`, the documented path (same API function as the deprecated
  `/payment/debit`).
- `DeleteUser` requires a valid `Email` or a positive `Id`: without them (or with an empty, zero or
  token-only target) the API would close the account of the API key owner itself.
- `toArray()` of a list response now contains its items (e.g. `['PaymentHistoryResponse' => [...]]`),
  it was empty.
- `PaymentNotification` refuses an empty API key.
- Debug log: `AccountNumber` and `VirtualIban` are masked.

## [2.3.1] - 2026-12-14

### Fixed

- Signature computation now matches the API for data nested on more than one level (e.g. `Products`
  in transaction results and notifications, lists of transactions with their `Client`, empty
  results). Such responses and notifications were wrongly reported as having an incorrect signature,
  or raised a PHP `Error`.
- Request signatures are computed on the parameters as the API receives them (form encoding):
  requests containing `null` values, booleans or nested arrays were rejected with error 12.
- `Request::execute()` no longer lets PHP `Error`s escape: any failure is returned as an unsuccessful
  `StandardResponse` with its error message, and logged (class, message, location) in debug mode.

## [2.3.0] - 2026-12-14

Security hardening release. Upgrade recommended for every integration, including CMS modules
(WordPress / WooCommerce, PrestaShop, ...) that bundle the SDK.

### Security

- TLS certificate verification is now enforced for every API call, with TLS 1.2 or higher,
  for both `CurlCaller` and `FgcCaller`. `FgcCaller` no longer follows HTTP redirects.
- Stricter validation of API response and push notification signatures
  (`Security::verifySignature()`).
- Sensitive data (card number, CVV, IBAN, tokens, secrets) is masked in the debug log by the new
  `LogSanitizer`. The API key is never written: an 8-character fingerprint is logged instead.
- The debug log is stored in the system temporary directory by default (no longer the current
  working directory) and created with restrictive permissions (`0600`).

### Added

- `Services::setCaBundle($path)` / `getCaBundle()`, also available on `CurlCaller` and `FgcCaller`,
  to provide a PEM CA bundle on hosts with a missing or outdated CA store.
- `Security::verifySignature($params, $apiKey, $signature)`, `Security::keyFingerprint($apiKey)` and
  `Security::hasCaseInsensitiveKeyCollision($params)`.
- Explicit error message on TLS failures (cURL errors 35, 51, 58, 60, 77, 83, 90) pointing to
  `setCaBundle()`.
- `StandardResponse::isSameSignature()` now returns `true` on verified responses.

### Changed

- `Logger::getFilePath()` returns the system temporary directory when no path was configured.
- `CurlCaller` no longer calls `curl_close()` on PHP >= 8.0 (no-op since 8.0, deprecated in 8.5).
- PHP 8.5 added to the CI matrix (tests and build); PHPUnit configuration migrated to the 9.x schema.
- Network tests (real TLS handshakes) are in the `network` PHPUnit group, excluded by default:
  `vendor/bin/phpunit --group network`.

### Upgrade notes

- Hosts with a broken CA store will now get a TLS error instead of silently connecting: fix the
  host configuration or call `setCaBundle()`.
- Notifications or responses whose top-level fields differ only by case (e.g. `Status` and `status`)
  are now rejected with a signature error. Nested data such as `OptionalData` is not affected.
- If the debug mode was enabled with a previous version, delete any `easytransac-sdk.txt` file left
  in web directories, and rotate the API key as a precaution.
- `Services::setCaBundle()` is only applied to callers exposing a `setCaBundle()` method (`CurlCaller`,
  `FgcCaller`): a custom `ICaller` implementation must handle TLS settings itself.
- `CurlCaller` and `FgcCaller` gained protected members (`$caBundle`, `getDefaultOptions()`,
  `releaseCurl()`, `getSslOptions()`): check for name clashes if you extend these classes.
- Debug log format: JSON payloads are re-encoded compactly after masking, and objects other than
  SDK entities and `stdClass` are written as `[object ClassName]`.
- The debug log is not written when the file belongs to another system user (e.g. a CLI cron and
  the web server sharing one path): give each its own directory with `setFilePath()`.
- If you relied on the log being written to the current directory, call
  `Logger::getInstance()->setFilePath()` explicitly.
