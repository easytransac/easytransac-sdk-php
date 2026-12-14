# EasyTransac SDK (PHP)

[![Build](https://github.com/easytransac/easytransac-sdk-php/actions/workflows/build.yml/badge.svg)](https://github.com/easytransac/easytransac-sdk-php/actions/workflows/build.yml)
[![PSR12](https://github.com/easytransac/easytransac-sdk-php/actions/workflows/psr12.yml/badge.svg)](https://github.com/easytransac/easytransac-sdk-php/actions/workflows/psr12.yml)
[![Test](https://github.com/easytransac/easytransac-sdk-php/actions/workflows/test.yml/badge.svg)](https://github.com/easytransac/easytransac-sdk-php/actions/workflows/test.yml)
[![Coverage Status](https://github.com/easytransac/easytransac-sdk-php/blob/code_quality/coverage_badge.svg?branch=code_quality)](https://github.com/easytransac/easytransac-sdk-php/actions/workflows/coverage-badge.yml)
[![Latest Stable Version](https://poser.pugx.org/easytransac/easytransac-sdk-php/version)](https://packagist.org/packages/easytransac/easytransac-sdk-php)

Make your EasyTransac API implementation easier with our SDK.

The EasyTransac SDK is a tool to process payments with the [EasyTransac API](https://www.easytransac.com/).

## What's New (v2.4.0)

- 12 API functions added: alternative payment methods, card and bank payouts, rebill update, SDD accounts list,
  individual user creation, user payout, user deletion, user logo, user activities, onboarding
- List responses (payment history, payment requests, operations, payouts, documents) expose their items with `getItems()`
- Every field returned by the API is readable with `getXxx()`, even when the entity does not describe it
- Version 2 and JSON push notifications, automatic detection with `PaymentNotification::getContentFromGlobals()`
- Refund, capture and operations responses keep all their fields

See [CHANGELOG.md](CHANGELOG.md) for details.

## v2.3.x — security hardening

Upgrade recommended. See [CHANGELOG.md](CHANGELOG.md) for details.

- TLS certificate verification is now always enforced, TLS >= 1.2 required
- New `Services::setCaBundle($path)` for hosts with a missing or outdated CA store
- Debug log: card number, CVV, IBAN, tokens and secrets are now masked, the API key is never written
- Debug log: written to the system temp directory by default (no longer the current working directory), file mode `0600`
- Stricter validation of response and notification signatures
- PHP 8.5 support (PHP `7.4` to `8.5`)

## Previous release (v2.2.x)

- Added `setEnvironment('sandbox')` for clean sandbox/production separation
- Full PHP `7.4` to `8.4` compatibility
- Deprecated PHP 5.6 support
- Improved response helpers and strict typing
- Added backend Drop-in session support
- Updated documentation

## Requirements

You need at least:

- PHP >= 7.4
- cURL in order to get clear error messages
- An API key provided by EasyTransac
- OpenSSL version 1.0.1 to support TLS v1.2 ciphers

## Installation

### By composer

```bash
composer require easytransac/easytransac-sdk-php
```

Or add this in your `composer.json`:

```json
{
  "require": {
    "easytransac/easytransac-sdk-php": "*"
  }
}
```

### Manually

In order to use it, you only need to require the autoload file `easytransac/easytransac-sdk-php/sdk/EasyTransac/autoload.php`.

## Unit Testing

Our test cases are written under PHPUnit. Please check the required PHPUnit version in the `composer.json` file.

## Sandbox Support

As of v2.0.0, the sandbox API is hosted separately at:

```text
https://sandbox.easytransac.com
```

Use the new method to enable sandbox mode:

```php
\EasyTransac\Core\Services::getInstance()->setEnvironment('sandbox');
```

No need to override API URLs manually.

## Security

### TLS

All calls to the EasyTransac API verify the server certificate and require TLS 1.2 or higher.
This cannot be disabled. If your host has no (or an outdated) CA store, calls fail with a
message mentioning `setCaBundle`: either fix `curl.cainfo` / `openssl.cafile` in `php.ini`,
or point the SDK to a PEM bundle (for example the [Mozilla CA bundle](https://curl.se/docs/caextract.html)):

```php
\EasyTransac\Core\Services::getInstance()->setCaBundle('/path/to/cacert.pem');
```

### Debug log

`setDebug(true)` writes requests and responses to `easytransac-sdk.txt`. Card numbers
(last 4 digits kept), CVV, IBAN and secrets are masked and the API key is never written,
but the log still contains customer personal data: enable it only to troubleshoot,
and store it **outside the web root**.

By default the file goes to the system temporary directory. To choose the directory:

```php
\EasyTransac\Core\Logger::getInstance()->setFilePath('/var/log/myshop/');
```

If you used the debug mode with a version prior to v2.3.0, look for `easytransac-sdk.txt`
files in your web directories, delete them and rotate your API key as a precaution.

### Notifications

Always validate push notifications with `PaymentNotification::getContent($data, $apiKey)`:
it throws a `RuntimeException` (code `12`) when the signature does not match.

- form-encoded notifications (default): `$data = $_POST;`
- JSON notifications: `$data = json_decode(file_get_contents('php://input'), true);`

- version 2 notifications (signature in the `X-Signature` header):
  `PaymentNotification::getContentV2(file_get_contents('php://input'), $_SERVER['HTTP_X_SIGNATURE'], $apiKey)`

`PaymentNotification::getContentFromGlobals($apiKey)` detects the format by itself.

## Samples

### Set up the configuration

```php
require_once(__DIR__ . '/vendor/easytransac/easytransac-sdk-php/sdk/EasyTransac/autoload.php');

\EasyTransac\Core\Services::getInstance()->provideAPIKey('YOUR_API_KEY_HERE');
\EasyTransac\Core\Services::getInstance()->setEnvironment('sandbox');
\EasyTransac\Core\Services::getInstance()->setDebug(true); // troubleshooting only, see "Security"
\EasyTransac\Core\Services::getInstance()->setRequestTimeout(30);
```

### Make a direct payment request

```php
$customer = (new EasyTransac\Entities\Customer())
    ->setFirstname('Demo')
    ->setLastname('Mini SDK')
    ->setCity('Strasbourg')
    ->setUid('a1b2c3d4');

$card = (new EasyTransac\Entities\CreditCard())
    ->setNumber('1111111111111111')
    ->setMonth('10')
    ->setYear('2025')
    ->setCVV('123');

$transaction = (new EasyTransac\Entities\DirectTransaction())
    ->setAmount(100)
    ->setClientIp('127.0.0.1')
    ->setCustomer($customer)
    ->setCreditCard($card);

$request = new EasyTransac\Requests\DirectPayment();
$response = $request->execute($transaction);

if ($response->isSuccess()) {
    $transactionItem = $response->getContent();

    if ($transactionItem->getSecure()) {
        echo $transactionItem->getSecureUrl();
    } else {
        var_dump($transactionItem->getStatus());
        var_dump($transactionItem->getTid());
    }
} else {
    var_dump($response->getErrorMessage());
}
```

### Push payment notification

```php
try {
    // Form, JSON and version 2 (X-Signature header) notifications are detected automatically.
    $notification = \EasyTransac\Core\PaymentNotification::getContentFromGlobals($myApiKey);
} catch (\RuntimeException $e) {
    http_response_code(400); // incorrect signature or empty notification
    exit;
}

var_dump($notification->getNotificationType()); // transaction, page or refund
var_dump($notification->getStatus());
```

### Read list responses

```php
$response = (new EasyTransac\Requests\PaymentHistory())->execute(new EasyTransac\Entities\PaymentHistoryRequest());

foreach ($response->getContent()->getItems() as $transaction) {
    var_dump($transaction->getTid(), $transaction->getStatus());
}
```

### Read any response field

Every field returned by the API is available with a getter named after it, even when the entity has no
dedicated method (field names are case-insensitive), and with `getResponseFields()`. Nested blocks are
returned as arrays. These fields are never sent back if the entity is reused in a request:

```php
$transaction = $response->getContent();

var_dump($transaction->getErrorCode());
var_dump($transaction->getProcessing()['AuthCode'] ?? null);
var_dump($transaction->getProducts());
```

### Other API functions

| API function | Request | Entity sent | Sample |
|---|---|---|---|
| `/payment/alternative` | `AlternativePayment` | `AlternativeTransaction` | `samples/alternative-payment.php` |
| `/payout/card` | `CardPayoutPayment` | `CardPayout` | `samples/card-payout.php` |
| `/payout/bank` | `BankPayoutPayment` | `BankPayout` | `samples/bank-payout.php` |
| `/payment/rebill/update` | `RebillUpdatePayment` | `RebillUpdate` | `samples/rebill-update.php` |
| `/payment/sdd/list` | `SddList` | `Customer` (ClientId) | `samples/sdd-list.php` |
| `/user/add/individual` | `AddIndividualUser` | `User` | |
| `/user/payout` | `UserPayout` | `UserPayoutRequest` | `samples/user-payout.php` |
| `/user/delete` | `DeleteUser` | `UserDeletion` | |
| `/user/logo` | `UpdateUserLogo` | `UserLogo::fromFile($path)` | |
| `/user/activity/get` | `GetUserActivities` | `UserReference` | |
| `/user/activity/update` | `UpdateUserActivities` | `ActivitiesUpdate` | |
| `/onboarding/init` | `OnboardingInit` | `OnboardingRequest` | `samples/onboarding-init.php` |

### Get base API response in JSON and Array

```php
$request = new EasyTransac\Requests\DirectPayment();
$response = $request->execute($transaction);

var_dump($response->getRealJsonResponse());
var_dump($response->getRealArrayResponse());
```

### Create a Drop-in session token

The Drop-in flow starts on the backend with `POST /api/dropin/session`.

Important:

- `Providers` is required by the EasyTransac API
- pass it on the transaction with `->setProviders(...)`
- `setProviders()` accepts either a comma-separated string or an array
- array values are trimmed, lowercased, deduplicated, and serialized for the API
- examples: `card`, `applepay,googlepay,card`, or `['applepay', 'googlepay']`

```php
use EasyTransac\Core\Services;
use EasyTransac\Entities\Customer;
use EasyTransac\Entities\DropinSessionTransaction;
use EasyTransac\Requests\DropinSession;

Services::getInstance()
    ->provideAPIKey('your_api_key')
    ->setEnvironment(Services::ENV_SANDBOX);

$customer = (new Customer())
    ->setFirstname('John')
    ->setLastname('Doe')
    ->setEmail('john.doe@example.com');

$transaction = (new DropinSessionTransaction())
    ->setOrderId('ORDER-123')
    ->setAmount(1000)
    ->setDescription('Drop-in test order')
    ->setLanguage('FRE')
    ->setReturnUrl('https://merchant.test/return')
    ->setCancelUrl('https://merchant.test/cancel')
    ->setNotificationUrl('https://merchant.test/notify')
    ->setProviders(['applepay', 'googlepay'])
    ->setCustomer($customer);

$response = (new DropinSession())->execute($transaction);

if (!$response->isSuccess()) {
    var_dump($response->getErrorCode(), $response->getErrorMessage());
    exit(1);
}

$session = $response->getContent();
var_dump([
    'token' => $session->getToken(),
    'request_id' => $session->getRequestId(),
    'status' => $session->getStatus(),
]);
```

You can now pass the returned session token to the EasyTransac frontend Drop-in widget.
