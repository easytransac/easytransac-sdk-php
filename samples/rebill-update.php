<?php

require_once __DIR__ . '/../sdk/EasyTransac/autoload.php';
require_once __DIR__ . '/../bootstrap.php';

use EasyTransac\Core\Services;
use EasyTransac\Entities\RebillUpdate;
use EasyTransac\Requests\RebillUpdatePayment;

Services::getInstance()
    ->provideAPIKey('your_api_key')
    ->setEnvironment(Services::ENV_SANDBOX);

$update = (new RebillUpdate())
    ->setTid('a1b2c3d4')
    ->setStatus('cancelled');

$response = (new RebillUpdatePayment())->execute($update);

if ($response->isSuccess()) {
    var_dump($response->getContent()->getRebillStatus(), $response->getContent()->getRebillCount());
} else {
    var_dump($response->getErrorCode(), $response->getErrorMessage());
}
