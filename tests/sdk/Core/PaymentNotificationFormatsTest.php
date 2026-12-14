<?php

use EasyTransac\Core\PaymentNotification;
use EasyTransac\Core\Security;
use PHPUnit\Framework\TestCase;

/**
 * Notification formats sent by the API (WebhookComponent): form-encoded and JSON
 * bodies signed with Security::getSignature(), version 2 JSON bodies signed with
 * HMAC-SHA256 in the X-Signature header.
 */
class PaymentNotificationFormatsTest extends TestCase
{
    private const API_KEY = 'notif-key';

    /** @var array */
    private $server;

    /** @var array */
    private $post;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        $this->post = $_POST;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_POST = $this->post;
        FakeInputNotification::$body = '';
    }

    private function payload(): array
    {
        return [
            'NotificationType' => 'transaction',
            'Tid' => 'T1',
            'Status' => 'captured',
            'Amount' => '10.00',
            'Client' => ['Id' => 'c1', 'Email' => 'a@b.c'],
            'Products' => [['Id' => 'p1', 'Quantity' => 1]],
        ];
    }

    private function v2Body(): string
    {
        return json_encode($this->payload(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function testV2NotificationIsAccepted()
    {
        $body = $this->v2Body();
        $signature = hash_hmac('sha256', $body, self::API_KEY);
        $notification = PaymentNotification::getContentV2($body, $signature, self::API_KEY);

        $this->assertSame('captured', $notification->getStatus());
        $this->assertSame('a@b.c', $notification->getClient()->getEmail());
        $this->assertSame('p1', $notification->getProducts()[0]['Id']);
    }

    public function testV2SignatureIsCaseInsensitiveHex()
    {
        $body = $this->v2Body();
        $signature = strtoupper(hash_hmac('sha256', $body, self::API_KEY));

        $this->assertSame('T1', PaymentNotification::getContentV2($body, $signature, self::API_KEY)->getTid());
    }

    public function testV2TamperedBodyIsRejected()
    {
        $body = $this->v2Body();
        $signature = hash_hmac('sha256', $body, self::API_KEY);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionCode(12);
        PaymentNotification::getContentV2(str_replace('captured', 'refunded', $body), $signature, self::API_KEY);
    }

    public function testV2WrongKeyOrMissingSignatureIsRejected()
    {
        $body = $this->v2Body();
        foreach ([hash_hmac('sha256', $body, 'other'), '', null, true] as $signature) {
            try {
                PaymentNotification::getContentV2($body, $signature, self::API_KEY);
                $this->fail('Signature should have been rejected');
            } catch (RuntimeException $e) {
                $this->assertSame(12, $e->getCode());
            }
        }
    }

    public function testEmptyApiKeyIsRefused()
    {
        $body = $this->v2Body();
        foreach (['', '  ', null] as $key) {
            try {
                PaymentNotification::getContentV2($body, hash_hmac('sha256', $body, ''), $key);
                $this->fail('Empty API key should be refused');
            } catch (RuntimeException $e) {
                $this->assertSame('API key not supplied', $e->getMessage());
            }
        }

        $this->expectException(RuntimeException::class);
        PaymentNotification::getContent(['Tid' => 'a', 'Status' => 'b', 'Signature' => sha1('a$b$')], '');
    }

    public function testGlobalsDetectV2()
    {
        FakeInputNotification::$body = $this->v2Body();
        $_SERVER['HTTP_X_SIGNATURE'] = hash_hmac('sha256', FakeInputNotification::$body, self::API_KEY);

        $this->assertSame('T1', FakeInputNotification::getContentFromGlobals(self::API_KEY)->getTid());
    }

    public function testGlobalsDetectJsonBody()
    {
        $data = $this->payload();
        $data['Signature'] = Security::getSignature($data, self::API_KEY);
        FakeInputNotification::$body = json_encode($data);
        unset($_SERVER['HTTP_X_SIGNATURE']);
        $_SERVER['CONTENT_TYPE'] = 'application/json; charset=utf-8';

        $this->assertSame('captured', FakeInputNotification::getContentFromGlobals(self::API_KEY)->getStatus());
    }

    public function testGlobalsDefaultToFormPost()
    {
        $data = $this->payload();
        $data['Signature'] = Security::getSignature($data, self::API_KEY);
        parse_str(http_build_query($data), $_POST);
        unset($_SERVER['HTTP_X_SIGNATURE']);
        $_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';

        $this->assertSame('T1', FakeInputNotification::getContentFromGlobals(self::API_KEY)->getTid());
    }
}

// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses
class FakeInputNotification extends PaymentNotification
{
    /** @var string */
    public static $body = '';

    protected static function readBody(): string
    {
        return self::$body;
    }
}
