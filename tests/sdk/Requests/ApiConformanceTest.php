<?php

use EasyTransac\Core\CurlCaller;
use EasyTransac\Core\PaymentNotification;
use EasyTransac\Core\Security;
use EasyTransac\Core\Services;
use EasyTransac\Entities;
use EasyTransac\Requests;
use PHPUnit\Framework\TestCase;

/**
 * Responses shaped exactly like the API produces them (backend formatResult, Historic, Refund,
 * Banktransfer, Document and Paymentpage results), mapped by the SDK.
 */
class ApiConformanceTest extends TestCase
{
    private const API_KEY = 'conformance-key';

    /** @var string|null */
    private $calledUrl;

    private function respond($result): void
    {
        $body = json_encode([
            'Code' => 0,
            'Result' => $result,
            'Signature' => Security::getSignature(json_decode(json_encode($result)), self::API_KEY),
        ]);

        $caller = $this->getMockBuilder(CurlCaller::class)->getMock();
        $caller->method('call')->willReturnCallback(function ($url) use ($body) {
            $this->calledUrl = $url;
            return $body;
        });
        Services::getInstance()
            ->setCaller($caller)
            ->removeModifier()
            ->provideAPIKey(self::API_KEY)
            ->setEnvironment(Services::ENV_SANDBOX);
    }

    /**
     * Transaction result as built by PaymentProviderComponent::formatResult().
     */
    private function transaction(string $tid, string $status = 'captured'): array
    {
        return [
            'Tid' => $tid,
            'Uid' => 'u1',
            'OrderId' => 'ORDER-1',
            'Status' => $status,
            'Date' => '2026-12-01 10:00:00',
            'Amount' => '10.00',
            'FixFees' => '0.25',
            'Currency' => 'EUR',
            'ClientIP' => '1.2.3.4',
            'ClientIPCountry' => 'FRA',
            '3DSecure' => 'yes',
            'OneClick' => 'no',
            'ErrorCode' => null,
            'Client' => ['Id' => 'c1', 'Email' => 'john@doe.com', 'State' => 'active'],
            'Processing' => ['AuthCode' => '123456', 'ARN' => 'A1'],
            'Products' => [
                ['Id' => 'p1', 'Quantity' => 2, 'Amount' => '5.00', 'Name' => 'Book', 'Type' => 'product'],
            ],
        ];
    }

    public static function tearDownAfterClass(): void
    {
        Services::getInstance()->setCaller(new CurlCaller())->setEnvironment(Services::ENV_PRODUCTION);
    }

    public function testDirectPaymentKeepsEveryResponseField()
    {
        $this->respond($this->transaction('T1'));

        $response = (new Requests\DirectPayment())->execute(new Entities\DirectTransaction());

        $this->assertTrue($response->isSuccess(), (string) $response->getErrorMessage());
        $content = $response->getContent();
        $this->assertSame('T1', $content->getTid());
        $this->assertSame('EUR', $content->getCurrency());
        $this->assertSame('1.2.3.4', $content->getClientIp());
        $this->assertSame('123456', $content->getProcessing()['AuthCode']);
        $this->assertSame('Book', $content->getProducts()[0]['Name']);
        $this->assertSame('john@doe.com', $content->getClient()->getEmail());
        $this->assertSame('1.2.3.4', $content->getResponseFields()['ClientIP']);
        $this->assertArrayNotHasKey('ClientIP', $content->toArray());
    }

    public function testPaymentHistoryReturnsItems()
    {
        $this->respond([$this->transaction('T1'), $this->transaction('T2', 'refunded')]);

        $response = (new Requests\PaymentHistory())->execute(new Entities\PaymentHistoryRequest());

        $this->assertTrue($response->isSuccess(), (string) $response->getErrorMessage());
        $items = $response->getContent()->getItems();
        $this->assertCount(2, $items);
        $this->assertSame('T2', $items[1]->getTid());
        $this->assertSame('refunded', $items[1]->getStatus());
        $this->assertSame('1.2.3.4', $items[0]->getClientIp());
        $this->assertSame('FRA', $items[0]->getClientIpCountry());
        $this->assertSame('c1', $items[0]->getClient()->getId());
    }

    public function testPaymentRequestsHistoryReturnsItems()
    {
        $page = [
            'RequestId' => 'R1', 'OperationType' => 'payment', 'Status' => 'pending', 'Amount' => '10.00',
            'PageUrl' => 'https://www.easytransac.com/p/R1', 'Tid' => null, 'Retried' => 0, 'CanRetry' => 'yes',
        ];
        $this->respond([$page, ['RequestId' => 'R2'] + $page]);

        $response = (new Requests\PaymentRequestsHistory())->execute(new Entities\PaymentRequestsHistoryRequest());

        $items = $response->getContent()->getItems();
        $this->assertCount(2, $items);
        $this->assertSame('R2', $items[1]->getRequestId());
        $this->assertSame('yes', $items[0]->getCanRetry());
    }

    public function testOperationsListReturnsOperations()
    {
        // Historic::getResult()
        $operation = [
            'Id' => 'H1', 'UserId' => 42, 'Type' => 'payment', 'Date' => '2026-12-01 10:00:00',
            'Amount' => '10.00', 'Fees' => '-0.25', 'Balance' => '109.75', 'Currency' => 'EUR', 'PayoutId' => null,
        ];
        $this->respond([$operation, ['Id' => 'H2', 'Type' => 'payout', 'PayoutId' => 'B1'] + $operation]);

        $response = (new Requests\OperationsList())->execute(new Entities\OperationsListRequest());

        $this->assertInstanceOf(Entities\PaymentPageInfos::class, $response->getContent());
        $items = $response->getContent()->getItems();
        $this->assertInstanceOf(Entities\Operation::class, $items[0]);
        $this->assertCount(2, $items);
        $this->assertSame('109.75', $items[0]->getBalance());
        $this->assertSame('B1', $items[1]->getPayoutId());
        $this->assertSame(42, $items[0]->getUserId());
    }

    public function testPayoutsListReturnsItems()
    {
        // Banktransfer::getResult()
        $payout = [
            'Id' => 'B1', 'UserId' => 42, 'Status' => 'done', 'Amount' => '100.00', 'Currency' => 'EUR',
            'Iban' => 'FR76...0189', 'Bic' => 'BNPAFRPP', 'Reference' => 'REF1', 'Date' => '2026-12-01', 'Reason' => '',
        ];
        $this->respond([$payout]);

        $response = (new Requests\PayoutsList())->execute(new Entities\PayoutsListRequest());

        $items = $response->getContent()->getItems();
        $this->assertCount(1, $items);
        $this->assertSame('B1', $items[0]->getId());
        $this->assertSame('REF1', $items[0]->getReference());
    }

    public function testFindDocumentReturnsItemsAndGetDocumentStillWorks()
    {
        $document = ['Id' => 'D1', 'UserId' => 42, 'DocumentType' => 'id', 'Status' => 'valid', 'Date' => '2026-12-01'];
        $this->respond([$document, ['Id' => 'D2'] + $document]);

        $items = (new Requests\FindDocument())->execute(new Entities\DocumentRequest())->getContent()->getItems();
        $this->assertCount(2, $items);
        $this->assertSame('D2', $items[1]->getId());
        $this->assertSame(42, $items[0]->getUserId());

        $this->respond($document);
        $single = (new Requests\GetDocument())->execute(new Entities\DocumentRequest())->getContent();
        $this->assertSame('D1', $single->getId());
        $this->assertSame([], $single->getItems());
    }

    public function testRefundReturnsRefundResult()
    {
        // Refund::getResult()
        $this->respond([
            'UserId' => 42, 'Amount' => '10.00', 'AmountRefund' => '4.00', 'DateRefund' => '2026-12-02',
            'Date' => '2026-12-01', 'Status' => 'refunded', 'Tid' => 'T1', 'CountRefund' => 1, 'Currency' => 'EUR',
            'Reason' => 'damaged',
        ]);

        $response = (new Requests\PaymentRefund())->execute((new Entities\Refund())->setTid('T1'));

        $content = $response->getContent();
        $this->assertInstanceOf(Entities\PaymentPageInfos::class, $content);
        $this->assertSame('refunded', $content->getStatus());
        $this->assertSame('4.00', $content->getAmountRefund());
        $this->assertSame(1, $content->getCountRefund());
        $this->assertSame('damaged', $content->getReason());
    }

    public function testCaptureReturnsTheTransaction()
    {
        $this->respond($this->transaction('T1'));

        $content = (new Requests\Capture())->execute((new Entities\PaymentCapture())->setTid('T1'))->getContent();

        $this->assertInstanceOf(Entities\PaymentCapture::class, $content);
        $this->assertSame('captured', $content->getStatus());
        $this->assertSame('ORDER-1', $content->getOrderId());
    }

    public function testDebitPaymentUsesTheDocumentedPath()
    {
        $this->respond($this->transaction('T1', 'pending'));

        (new Requests\DebitPayment())->execute(new Entities\DebitTransaction());

        $this->assertSame(Services::URL_SANDBOX . '/payment/sdd/init', $this->calledUrl);
    }

    public function testCancellationHasATypedTid()
    {
        $this->assertTrue(method_exists(Entities\Cancellation::class, 'setTid'));
        $this->assertSame(['Tid' => 'T1'], (new Entities\Cancellation())->setTid('T1')->toArray());
    }

    public function testResponseEntityReusedAsRequestSendsOnlyItsOwnFields()
    {
        // FindUser, then UpdateUser with the same entity: only mapped and merchant-set fields are sent.
        $this->respond([
            'Id' => 77, 'Email' => 'jane@doe.com', 'Phone' => '0600000000',
            'BanktransfersBehavior' => 'blocked', 'Status' => 'active', 'SoftPos' => ['Enabled' => 'no'],
        ]);
        $user = (new Requests\FindUser())->execute(new Entities\FindUserBy())->getContent();
        $this->assertSame('blocked', $user->getBanktransfersBehavior());

        $sent = null;
        $caller = $this->getMockBuilder(CurlCaller::class)->getMock();
        $caller->method('call')->willReturnCallback(function ($url, $params) use (&$sent) {
            $sent = $params;
            return '{}';
        });
        Services::getInstance()->setCaller($caller);
        (new Requests\UpdateUser())->execute($user->setPhone('0611111111'));

        unset($sent['Signature'], $sent['Version']);
        $this->assertSame(['Id' => 77, 'Email' => 'jane@doe.com', 'Phone' => '0611111111'], $sent);
    }

    public function testHydratingARequestEntityDoesNotForwardUnknownInput()
    {
        $transaction = (new Entities\DirectTransaction())->hydrate((object) ['Amount' => 100, 'Token' => 'injected']);

        $this->assertSame(['Amount' => 100], $transaction->toArray());
    }

    public function testMagicSetterStillWinsOverMappedFieldInGetter()
    {
        $card = (new Entities\CreditCard())->setCardNumber('4970100000000154');

        $this->assertSame('4970100000000154', $card->getCardNumber());
    }

    public function testPageAndRefundNotificationsExposeTheirFields()
    {
        $page = [
            'NotificationType' => 'page', 'RequestId' => 'R1', 'Tid' => '', 'Status' => 'paid',
            'PageUrl' => 'https://x/p', 'PaymentStatus' => 'captured', 'CanRetry' => 'no',
        ];
        $page['Signature'] = Security::getSignature($page, self::API_KEY);
        $notification = PaymentNotification::getContent($page, self::API_KEY);
        $this->assertSame('https://x/p', $notification->getPageUrl());
        $this->assertSame('captured', $notification->getPaymentStatus());

        $refund = ['NotificationType' => 'refund', 'Tid' => 'T1', 'Status' => 'refunded', 'CountRefund' => '2'];
        $refund['Signature'] = Security::getSignature($refund, self::API_KEY);
        $this->assertSame('2', PaymentNotification::getContent($refund, self::API_KEY)->getCountRefund());
    }
}
