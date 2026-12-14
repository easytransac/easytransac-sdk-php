<?php

require_once __DIR__ . '/../sdk/EasyTransac/autoload.php';
require_once __DIR__ . '/../bootstrap.php';

use EasyTransac\Core\Services;
use EasyTransac\Entities\CardPayout;
use EasyTransac\Entities\CreditCard;
use EasyTransac\Entities\Customer;
use EasyTransac\Requests\CardPayoutPayment;

Services::getInstance()
    ->provideAPIKey('your_api_key')
    ->setEnvironment(Services::ENV_SANDBOX);

$card = (new CreditCard())
    ->setNumber('4970100000000154')
    ->setMonth('12')
    ->setYear('2030');

$customer = (new Customer())
    ->setEmail('john.doe@example.com')
    ->setFirstname('John')
    ->setLastname('Doe');

// OrderId is the idempotency key: never send a new OrderId to retry the same payout.
$payout = (new CardPayout())
    ->setAmount(500)
    ->setOrderId('PAYOUT-123')
    ->setClientIp('127.0.0.1')
    ->setCreditCard($card)
    ->setCustomer($customer);

$response = (new CardPayoutPayment())->execute($payout);

if ($response->isSuccess()) {
    var_dump($response->getContent()->getStatus(), $response->getContent()->getTid());
} else {
    var_dump($response->getErrorCode(), $response->getErrorMessage());
}
