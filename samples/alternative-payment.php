<?php

require_once __DIR__ . '/../sdk/EasyTransac/autoload.php';
require_once __DIR__ . '/../bootstrap.php';

use EasyTransac\Core\Services;
use EasyTransac\Entities\AlternativeTransaction;
use EasyTransac\Entities\Customer;
use EasyTransac\Requests\AlternativePayment;

Services::getInstance()
    ->provideAPIKey('your_api_key')
    ->setEnvironment(Services::ENV_SANDBOX);

$customer = (new Customer())
    ->setEmail('john.doe@example.com')
    ->setFirstname('John')
    ->setLastname('Doe')
    ->setCountry('NLD');

$transaction = (new AlternativeTransaction())
    ->setAmount(1000)
    ->setPaymentMethod('IDEAL')
    ->setOrderId('ORDER-123')
    ->setReturnUrl('https://merchant.test/return')
    ->setClientIp('127.0.0.1')
    ->setCustomer($customer);

$response = (new AlternativePayment())->execute($transaction);

if ($response->isSuccess()) {
    // Redirect the customer, the final status comes with the notification.
    header('Location: ' . $response->getContent()->getRedirectUrl());
} else {
    var_dump($response->getErrorCode(), $response->getErrorMessage());
}
