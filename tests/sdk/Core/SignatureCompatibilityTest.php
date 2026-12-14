<?php

use EasyTransac\Core\CurlCaller;
use EasyTransac\Core\PaymentNotification;
use EasyTransac\Core\Security;
use EasyTransac\Core\Services;
use EasyTransac\Entities\PaymentHistoryRequest;
use EasyTransac\Requests\PaymentHistory;
use PHPUnit\Framework\TestCase;

/**
 * Signatures computed by the EasyTransac API for payloads nested on several levels.
 * Expected values come from the API algorithm (PaymentProviderComponent::getSignature).
 */
class SignatureCompatibilityTest extends TestCase
{
    private const API_KEY = 'myApiKey';

    public function signedPayloads(): array
    {
        return [
            'products (2 levels)' => [
                [
                    'Tid' => 'T1',
                    'Status' => 'captured',
                    'Amount' => '10.00',
                    'Products' => [
                        ['Id' => 'p1', 'Name' => 'Book', 'Quantity' => 2, 'Amount' => '5.00'],
                        ['Id' => 'p2', 'Name' => 'Pen', 'Quantity' => 1, 'Amount' => '0.00'],
                    ],
                ],
                'e4338939cb576e6a068b3ac3982c125e93494897',
            ],
            'list of transactions with client' => [
                [
                    ['Tid' => 'T1', 'Amount' => '1.00', 'Client' => ['Id' => 'c1', 'Email' => 'a@b.c']],
                    ['Tid' => 'T2', 'Amount' => '2.00', 'Client' => ['Id' => 'c2', 'Email' => 'd@e.f']],
                ],
                '2b70065f3628fcfaaaaec7d88f72bfc0901c0aec',
            ],
            'empty result' => [[], 'b84f703e1c26d0b3a204c465f44686dc7b23fc71'],
            'deep nesting and empty value' => [
                ['A' => ['B' => ['C' => ['D' => 'x']]], 'e' => ''],
                '46d59b8b92e0dd57e1a536ee806f296a641a5d42',
            ],
        ];
    }

    /**
     * @dataProvider signedPayloads
     */
    public function testMatchesApiSignatureForArrays(array $payload, string $expected)
    {
        $this->assertSame($expected, Security::getSignature($payload, self::API_KEY));
    }

    /**
     * @dataProvider signedPayloads
     */
    public function testMatchesApiSignatureForDecodedJson(array $payload, string $expected)
    {
        // API responses reach the SDK through json_decode(): nested stdClass objects.
        $decoded = json_decode(json_encode(['Result' => $payload]))->Result;
        $this->assertSame($expected, Security::getSignature($decoded, self::API_KEY));
    }

    public function testNotificationWithProductsIsAccepted()
    {
        $data = $this->signedPayloads()['products (2 levels)'][0];
        $data['Signature'] = 'e4338939cb576e6a068b3ac3982c125e93494897';

        // What the merchant receives in $_POST for a form-encoded notification.
        parse_str(http_build_query($data), $post);

        $notification = PaymentNotification::getContent($post, self::API_KEY);
        $this->assertSame('captured', $notification->getStatus());
    }

    public function testListResponseNestedTwoLevelsDoesNotCrash()
    {
        $list = $this->signedPayloads()['list of transactions with client'][0];
        $caller = $this->getMockBuilder(CurlCaller::class)->getMock();
        $caller->method('call')->willReturn(json_encode([
            'Code' => 0,
            'Result' => $list,
            'Signature' => '2b70065f3628fcfaaaaec7d88f72bfc0901c0aec',
        ]));
        Services::getInstance()->setCaller($caller)->removeModifier()->provideAPIKey(self::API_KEY);

        $response = (new PaymentHistory())->execute(new PaymentHistoryRequest());

        $this->assertTrue($response->isSuccess(), (string) $response->getErrorMessage());
    }

    public function testErrorsAreReturnedAsResponseNotThrown()
    {
        $caller = $this->getMockBuilder(CurlCaller::class)->getMock();
        $caller->method('call')->willThrowException(new TypeError('boom'));
        Services::getInstance()->setCaller($caller)->removeModifier()->provideAPIKey(self::API_KEY);

        $response = (new PaymentHistory())->execute(new PaymentHistoryRequest());

        $this->assertFalse($response->isSuccess());
        $this->assertSame('boom', $response->getErrorMessage());
    }

    public function requestParams(): array
    {
        return [
            'empty array' => [['Tid' => 't1', 'Meta' => []]],
            'null value' => [['Tid' => 't1', 'Description' => null]],
            'booleans' => [['Tid' => 't1', 'Live' => true, 'Test' => false]],
            'nested with null' => [['Tid' => 't1', 'OptionalData' => ['a' => null, 'b' => ['c' => '1']]]],
            'plain' => [['Tid' => 't1', 'Amount' => 100, 'Email' => 'a@b.c']],
        ];
    }

    /**
     * The API checks the signature against the form fields it receives ($_POST).
     *
     * @dataProvider requestParams
     */
    public function testRequestSignatureIsAcceptedByTheApi(array $params)
    {
        $sent = null;
        $caller = $this->getMockBuilder(CurlCaller::class)->getMock();
        $caller->method('call')->willReturnCallback(function ($url, $p) use (&$sent) {
            $sent = $p;
            return '{}';
        });
        Services::getInstance()->setCaller($caller)->removeModifier()->provideAPIKey(self::API_KEY);

        Services::getInstance()->call('/payment/status', $params);
        parse_str(http_build_query($sent), $post);

        $this->assertSame(self::apiSignature($post, self::API_KEY), $post['Signature']);
    }

    /**
     * Reference copy of the API algorithm (PaymentProviderComponent::getSignature, case-insensitive).
     */
    private static function apiSignature(array $params, string $apiKey): string
    {
        unset($params['Signature'], $params['signature']);

        return sha1(implode('$', self::apiFormat($params)) . '$' . $apiKey);
    }

    private static function apiFormat(array $params): array
    {
        $params = array_change_key_case($params);
        ksort($params);
        foreach ($params as $key => $value) {
            if (is_array($value)) {
                $value = array_change_key_case($value);
                ksort($value);
                $params[$key] = implode('$', self::apiFormat($value));
            }
        }

        return $params;
    }

    public static function tearDownAfterClass(): void
    {
        Services::getInstance()->setCaller(new CurlCaller());
    }
}
