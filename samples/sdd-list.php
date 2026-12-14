<?php

require_once __DIR__ . '/../sdk/EasyTransac/autoload.php';
require_once __DIR__ . '/../bootstrap.php';

use EasyTransac\Core\Services;
use EasyTransac\Entities\Customer;
use EasyTransac\Requests\SddList;

Services::getInstance()
    ->provideAPIKey('your_api_key')
    ->setEnvironment(Services::ENV_SANDBOX);

$response = (new SddList())->execute((new Customer())->setClientId('a1b2c3d4'));

if ($response->isSuccess()) {
    foreach ($response->getContent()->getItems() as $account) {
        var_dump($account->getAlias(), $account->getIban(), $account->getMandate());
    }
} else {
    var_dump($response->getErrorCode(), $response->getErrorMessage());
}
