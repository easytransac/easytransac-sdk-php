<?php

require_once __DIR__ . '/../sdk/EasyTransac/autoload.php';
require_once __DIR__ . '/../bootstrap.php';

use EasyTransac\Core\Services;
use EasyTransac\Entities\OnboardingRequest;
use EasyTransac\Requests\OnboardingInit;

Services::getInstance()
    ->provideAPIKey('your_api_key')
    ->setEnvironment(Services::ENV_SANDBOX);

$request = (new OnboardingRequest())
    ->setEmail('merchant@example.com')
    ->setReturnUrl('https://merchant.test/onboarding/done');

$response = (new OnboardingInit())->execute($request);

if ($response->isSuccess()) {
    header('Location: ' . $response->getContent()->getRedirectUrl());
} else {
    var_dump($response->getErrorCode(), $response->getErrorMessage());
}
