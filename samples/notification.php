<?php

require_once __DIR__ . '/../sdk/EasyTransac/autoload.php';
require_once __DIR__ . '/../bootstrap.php';

use EasyTransac\Core\PaymentNotification;

try {
    // Form, JSON and version 2 (X-Signature header) notifications are detected automatically.
    $notification = PaymentNotification::getContentFromGlobals('your_api_key');
} catch (RuntimeException $e) {
    http_response_code(400);
    exit;
}

if ($notification->getNotificationType() === 'transaction' && $notification->getStatus() === 'captured') {
    // Mark the order $notification->getOrderId() as paid.
}
