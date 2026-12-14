<?php

require_once __DIR__ . '/../sdk/EasyTransac/autoload.php';
require_once __DIR__ . '/../bootstrap.php';

use EasyTransac\Core\Services;
use EasyTransac\Entities\BankPayout;
use EasyTransac\Entities\Customer;
use EasyTransac\Requests\BankPayoutPayment;

Services::getInstance()
    ->provideAPIKey('your_api_key')
    ->setEnvironment(Services::ENV_SANDBOX);

$customer = (new Customer())
    ->setEmail('john.doe@example.com')
    ->setFirstname('John')
    ->setLastname('Doe');

// OrderId is the idempotency key: never send a new OrderId to retry the same payout.
$payout = (new BankPayout())
    ->setAmount(500)
    ->setOrderId('PAYOUT-124')
    ->setAccountNumber('FR7630006000011234567890189')
    ->setAccountOwner('John Doe')
    ->setClientIp('127.0.0.1')
    ->setCustomer($customer);

$response = (new BankPayoutPayment())->execute($payout);

if ($response->isSuccess()) {
    var_dump($response->getContent()->getStatus(), $response->getContent()->getTid());
} else {
    var_dump($response->getErrorCode(), $response->getErrorMessage());
}
