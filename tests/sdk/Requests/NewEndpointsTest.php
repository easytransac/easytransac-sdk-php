<?php

use EasyTransac\Core\CurlCaller;
use EasyTransac\Core\Security;
use EasyTransac\Core\Services;
use EasyTransac\Entities;
use EasyTransac\Requests;
use PHPUnit\Framework\TestCase;

/**
 * Endpoints documented in the API reference: path called, parameters sent (as the API reads
 * them) and response mapping, with results shaped like the API builds them.
 */
class NewEndpointsTest extends TestCase
{
    private const API_KEY = 'endpoints-key';

    /** @var string|null */
    private $url;

    /** @var array|null */
    private $sent;

    private function respond($result): void
    {
        $body = json_encode([
            'Code' => 0,
            'Result' => $result,
            'Signature' => Security::getSignature(json_decode(json_encode($result)), self::API_KEY),
        ]);
        $caller = $this->getMockBuilder(CurlCaller::class)->getMock();
        $caller->method('call')->willReturnCallback(function ($url, $params) use ($body) {
            $this->url = $url;
            $this->sent = $params;
            return $body;
        });
        Services::getInstance()
            ->setCaller($caller)
            ->removeModifier()
            ->provideAPIKey(self::API_KEY)
            ->setEnvironment(Services::ENV_SANDBOX);
    }

    private function assertCalled(string $path, array $expectedParams): void
    {
        $this->assertSame(Services::URL_SANDBOX . $path, $this->url);
        // What the API reads: the form-encoded body, keys in any order.
        parse_str(http_build_query($this->sent), $sent);
        unset($sent['Signature'], $sent['Version']);
        ksort($sent);
        ksort($expectedParams);
        $this->assertSame($expectedParams, $sent);
    }

    private function customer(): Entities\Customer
    {
        return (new Entities\Customer())->setEmail('john@doe.com')->setFirstname('John')->setLastname('Doe');
    }

    private function transaction(array $extra = []): array
    {
        return $extra + ['Tid' => 'T1', 'Status' => 'pending', 'Amount' => '10.00', 'OrderId' => 'O1'];
    }

    public static function tearDownAfterClass(): void
    {
        Services::getInstance()->setCaller(new CurlCaller())->setEnvironment(Services::ENV_PRODUCTION);
    }

    public function testAlternativePayment()
    {
        $this->respond($this->transaction(['RedirectUrl' => 'https://www.easytransac.com/api/payment/forward/T1']));

        $transaction = (new Entities\AlternativeTransaction())
            ->setAmount(1000)
            ->setPaymentMethod('IDEAL')
            ->setReturnUrl('https://shop.test/return')
            ->setClientIp('1.2.3.4')
            ->setCustomer($this->customer()->setCountry('NLD'));
        $response = (new Requests\AlternativePayment())->execute($transaction);

        $this->assertCalled('/payment/alternative', [
            'Amount' => '1000', 'ReturnUrl' => 'https://shop.test/return', 'PaymentMethod' => 'IDEAL',
            'ClientIp' => '1.2.3.4', 'Email' => 'john@doe.com', 'Firstname' => 'John', 'Lastname' => 'Doe',
            'Country' => 'NLD',
        ]);
        $this->assertSame(
            'https://www.easytransac.com/api/payment/forward/T1',
            $response->getContent()->getRedirectUrl()
        );
    }

    public function testRebillUpdate()
    {
        // Rebill::getResult()
        $this->respond([
            'RebillId' => 'RB1', 'RebillStatus' => 'cancelled', 'RebillRecurrence' => 'monthly', 'RebillCount' => 3,
            'Amount' => '9.99', 'DownPayment' => '0.00', 'OriginalPaymentTid' => 'T1', 'ModifiedByClient' => 'no',
            'Reason' => null,
        ]);

        $response = (new Requests\RebillUpdatePayment())
            ->execute((new Entities\RebillUpdate())->setTid('T1')->setStatus('cancelled'));

        $this->assertCalled('/payment/rebill/update', ['Tid' => 'T1', 'Status' => 'cancelled']);
        $this->assertInstanceOf(Entities\Rebill::class, $response->getContent());
        $this->assertSame('cancelled', $response->getContent()->getRebillStatus());
        $this->assertSame(3, $response->getContent()->getRebillCount());
    }

    public function testCardPayout()
    {
        $this->respond($this->transaction(['Status' => 'captured']));

        $card = (new Entities\CreditCard())->setNumber('4970100000000154')->setMonth('12')->setYear('2030');
        $payout = (new Entities\CardPayout())
            ->setAmount(500)
            ->setOrderId('PAYOUT-1')
            ->setClientIp('1.2.3.4')
            ->setCreditCard($card)
            ->setCustomer($this->customer());
        $response = (new Requests\CardPayoutPayment())->execute($payout);

        $this->assertCalled('/payout/card', [
            'Amount' => '500', 'OrderId' => 'PAYOUT-1', 'ClientIp' => '1.2.3.4', 'CardMonth' => '12',
            'CardNumber' => '4970100000000154', 'CardYear' => '2030', 'Email' => 'john@doe.com',
            'Firstname' => 'John', 'Lastname' => 'Doe',
        ]);
        $this->assertSame('captured', $response->getContent()->getStatus());
    }

    public function testBankPayout()
    {
        $this->respond($this->transaction());

        $payout = (new Entities\BankPayout())
            ->setAmount(500)
            ->setOrderId('PAYOUT-2')
            ->setAccountNumber('FR7630006000011234567890189')
            ->setAccountOwner('John Doe')
            ->setClientIp('1.2.3.4')
            ->setCustomer($this->customer());
        (new Requests\BankPayoutPayment())->execute($payout);

        $this->assertCalled('/payout/bank', [
            'Amount' => '500', 'AccountNumber' => 'FR7630006000011234567890189', 'AccountOwner' => 'John Doe',
            'OrderId' => 'PAYOUT-2', 'ClientIp' => '1.2.3.4', 'Email' => 'john@doe.com', 'Firstname' => 'John',
            'Lastname' => 'Doe',
        ]);
    }

    public function testSddList()
    {
        $iban = [
            'ClientId' => 'C1', 'Alias' => 'IB1', 'Iban' => 'FR76********************189', 'Bic' => 'BNPAFRPP',
            'AccountOwner' => 'John Doe', 'Mandate' => 'signed',
        ];
        $this->respond([$iban, ['Alias' => 'IB2', 'Mandate' => 'pending'] + $iban]);

        $response = (new Requests\SddList())->execute((new Entities\Customer())->setClientId('C1'));

        $this->assertCalled('/payment/sdd/list', ['ClientId' => 'C1']);
        $items = $response->getContent()->getItems();
        $this->assertCount(2, $items);
        $this->assertSame('pending', $items[1]->getMandate());
    }

    public function testAddIndividualUser()
    {
        $this->respond(['Id' => 77, 'Email' => 'jane@doe.com', 'Status' => 'active', 'Currency' => 'EUR']);

        $user = (new Entities\User())->setEmail('jane@doe.com')->setFirstname('Jane')->setLastname('Doe');
        $response = (new Requests\AddIndividualUser())->execute($user);

        $this->assertCalled(
            '/user/add/individual',
            ['Email' => 'jane@doe.com', 'Firstname' => 'Jane', 'Lastname' => 'Doe']
        );
        $this->assertSame(77, $response->getContent()->getId());
        $this->assertSame('EUR', $response->getContent()->getCurrency());
    }

    public function testUserPayout()
    {
        // Banktransfer::getResult(), one payout per MID.
        $this->respond([
            ['Id' => 'B1', 'UserId' => 77, 'Status' => 'pending', 'Amount' => '60.00', 'Currency' => 'EUR'],
            ['Id' => 'B2', 'UserId' => 77, 'Status' => 'pending', 'Amount' => '40.00', 'Currency' => 'EUR'],
        ]);

        $response = (new Requests\UserPayout())
            ->execute((new Entities\UserPayoutRequest())->setId('77')->setAmount(10000)->setReference('JULY'));

        $this->assertCalled('/user/payout', ['Id' => '77', 'Amount' => '10000', 'Reference' => 'JULY']);
        $this->assertCount(2, $response->getContent()->getItems());
        $this->assertSame('B2', $response->getContent()->getItems()[1]->getId());
    }

    public function testDeleteUser()
    {
        $this->respond(['Id' => 77, 'Message' => 'Utilisateur supprimé']);

        $response = (new Requests\DeleteUser())->execute((new Entities\UserDeletion())->setId('77')->setReason('test'));

        $this->assertCalled('/user/delete', ['Id' => '77', 'Reason' => 'test']);
        $this->assertSame('Utilisateur supprimé', $response->getContent()->getMessage());
    }

    public function testDeleteUserRequiresATarget()
    {
        $caller = $this->getMockBuilder(CurlCaller::class)->getMock();
        $caller->expects($this->never())->method('call');
        Services::getInstance()->setCaller($caller)->provideAPIKey(self::API_KEY);

        $deletions = [
            new Entities\UserDeletion(),
            (new Entities\UserDeletion())->setId('')->setReason('x'),
            (new Entities\UserDeletion())->setId('0'),
            (new Entities\UserDeletion())->setId('abc'),
            (new Entities\UserDeletion())->setEmail('not-an-email'),
            (new Entities\UserDeletion())->setToken('unknown-token'),
        ];
        foreach ($deletions as $deletion) {
            $response = (new Requests\DeleteUser())->execute($deletion);
            $this->assertFalse($response->isSuccess());
        }
    }

    public function testUpdateUserLogo()
    {
        $this->respond(['Id' => 77, 'Message' => 'Logo saved']);
        $file = tempnam(sys_get_temp_dir(), 'logo') . '.png';
        file_put_contents($file, "\x89PNG+binary/data");

        $logo = Entities\UserLogo::fromFile($file)->setId('77');
        (new Requests\UpdateUserLogo())->execute($logo);
        unlink($file);

        $this->assertCalled('/user/logo', [
            'Id' => '77', 'Content' => base64_encode("\x89PNG+binary/data"), 'Extension' => 'png',
        ]);
    }

    public function testUserLogoRejectsOtherFormats()
    {
        $this->expectException(InvalidArgumentException::class);
        Entities\UserLogo::fromFile(__FILE__);
    }

    public function testUserActivities()
    {
        $answer = ['LastUpdate' => '2026-12-01', 'Response' => 'yes', 'Status' => 'valid', 'Comment' => null];
        $this->respond(['NotProhibited' => $answer, 'ExpectedVolumes' => ['Response' => '0-1000'] + $answer]);

        $response = (new Requests\GetUserActivities())->execute((new Entities\UserReference())->setId('77'));

        $this->assertCalled('/user/activity/get', ['Id' => '77']);
        $this->assertSame('yes', $response->getContent()->getNotProhibited()['Response']);
        $this->assertSame('0-1000', $response->getContent()->getExpectedVolumes()['Response']);

        $update = (new Entities\ActivitiesUpdate())->setId('77')->setExpectedVolumes('+100000')->setNotProhibited(true);
        (new Requests\UpdateUserActivities())->execute($update);
        $this->assertCalled(
            '/user/activity/update',
            ['Id' => '77', 'ExpectedVolumes' => '+100000', 'NotProhibited' => 'yes']
        );
    }

    public function testUserWithoutActivities()
    {
        $this->respond(null);

        $response = (new Requests\GetUserActivities())->execute((new Entities\UserReference())->setId('77'));

        $this->assertTrue($response->isSuccess(), (string) $response->getErrorMessage());
        $this->assertNull($response->getContent()->getNotProhibited());
    }

    public function testOnboardingInit()
    {
        $this->respond([
            'Id' => 'OB1', 'Status' => 'pending', 'UserId' => 77, 'KYC' => '0',
            'RedirectUrl' => 'https://www.easytransac.com/api/onboarding/tok', 'Expires' => 1767225600,
        ]);

        $request = (new Entities\OnboardingRequest())
            ->setId('77')
            ->setReturnUrl('https://shop.test/kyc')
            ->setSendEmail(true);
        $response = (new Requests\OnboardingInit())->execute($request);

        $this->assertCalled(
            '/onboarding/init',
            ['Id' => '77', 'ReturnUrl' => 'https://shop.test/kyc', 'SendEmail' => 'yes']
        );
        $this->assertSame('https://www.easytransac.com/api/onboarding/tok', $response->getContent()->getRedirectUrl());
        $this->assertSame(1767225600, $response->getContent()->getExpires());
    }
}
