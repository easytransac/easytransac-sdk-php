<?php

require_once __DIR__ . '/../sdk/EasyTransac/autoload.php';
require_once __DIR__ . '/../bootstrap.php';

use EasyTransac\Core\Services;
use EasyTransac\Entities\UserPayoutRequest;
use EasyTransac\Requests\UserPayout;

Services::getInstance()
    ->provideAPIKey('your_api_key')
    ->setEnvironment(Services::ENV_SANDBOX);

// Without Amount, the whole requestable balance is paid out.
$request = (new UserPayoutRequest())
    ->setEmail('merchant@example.com')
    ->setReference('JULY');

$response = (new UserPayout())->execute($request);

if ($response->isSuccess()) {
    // One payout per acquirer account.
    foreach ($response->getContent()->getItems() as $payout) {
        var_dump($payout->getId(), $payout->getAmount(), $payout->getStatus());
    }
} else {
    var_dump($response->getErrorCode(), $response->getErrorMessage());
}
