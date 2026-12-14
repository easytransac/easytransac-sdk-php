<?php

use EasyTransac\Core\CurlCaller;
use EasyTransac\Core\FgcCaller;
use EasyTransac\Core\Logger;
use EasyTransac\Core\PaymentNotification;
use EasyTransac\Core\Security;
use EasyTransac\Core\Services;
use EasyTransac\Entities\CreditCard;
use EasyTransac\Entities\Customer;
use EasyTransac\Entities\DirectTransaction;
use EasyTransac\Requests\DirectPayment;
use PHPUnit\Framework\TestCase;

/**
 * Regression tests for the TLS, log redaction and signature hardening.
 */
class SecurityHardeningTest extends TestCase
{
    private const API_KEY = 'super-secret-api-key';
    private const PAN = '4539527688361959';

    /** @var string */
    private $logDir;

    protected function setUp(): void
    {
        $this->logDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'et-sdk-test-' . uniqid() . DIRECTORY_SEPARATOR;
        mkdir($this->logDir, 0700);
        Logger::getInstance()->setFilePath($this->logDir)->setActive(true);
        Services::getInstance()->removeModifier()->provideAPIKey(self::API_KEY)->setCaBundle(null);
    }

    protected function tearDown(): void
    {
        Logger::getInstance()->delete();
        Logger::getInstance()->setActive(false)->setFilePath('');
        @rmdir($this->logDir);
        Services::getInstance()->setCaller(new CurlCaller());
    }

    private function mockCallerReturning(string $response): CurlCaller
    {
        $caller = $this->getMockBuilder(CurlCaller::class)->getMock();
        $caller->method('call')->willReturn($response);
        Services::getInstance()->setCaller($caller);

        return $caller;
    }

    private function directTransaction(): DirectTransaction
    {
        $card = (new CreditCard())
            ->setNumber(self::PAN)
            ->setCVV('123')
            ->setMonth('10')
            ->setYear('2030');

        return (new DirectTransaction())
            ->setAmount(100)
            ->setCustomer((new Customer())->setEmail('john@doe.com'))
            ->setCreditCard($card);
    }

    private function log(): string
    {
        $file = Logger::getInstance()->getFilePath() . 'easytransac-sdk.txt';

        return file_exists($file) ? (string) file_get_contents($file) : '';
    }

    // ---------------------------------------------------------------- Logger

    public function testDebugLogNeverContainsCardDataNorApiKey()
    {
        $result = ['Tid' => 'xCww78db', 'Status' => 'captured', 'Amount' => '1.00'];
        // Bad signature on purpose: exercises the "signature diff" logging path too.
        $this->mockCallerReturning(json_encode(['Code' => 0, 'Result' => $result, 'Signature' => 'bad']));

        $response = (new DirectPayment())->execute($this->directTransaction());
        $this->assertFalse($response->isSuccess());

        $log = $this->log();
        $this->assertNotSame('', $log, 'debug log should have been written');
        $this->assertStringNotContainsString(self::PAN, $log);
        $this->assertStringNotContainsString('[CardCVV] => 123', $log);
        $this->assertStringNotContainsString('"CardCVV":"123"', $log);
        $this->assertStringNotContainsString(self::API_KEY, $log);
        $this->assertStringContainsString('************1959', $log);
        $this->assertStringContainsString('fingerprint: ' . Security::keyFingerprint(self::API_KEY), $log);
    }

    public function testNotificationSignatureFailureDoesNotLogApiKey()
    {
        try {
            $data = ['Tid' => 'a', 'Status' => 'captured', 'Signature' => 'bad'];
            PaymentNotification::getContent($data, self::API_KEY);
            $this->fail('Exception expected');
        } catch (RuntimeException $e) {
            $this->assertSame(12, $e->getCode());
        }

        $this->assertStringNotContainsString(self::API_KEY, $this->log());
    }

    public function testDefaultLogPathIsTempDirNotCwd()
    {
        Logger::getInstance()->setFilePath('');
        $this->assertSame(
            rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR,
            Logger::getInstance()->getFilePath()
        );
    }

    public function testLogFileIsOwnerOnly()
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped('POSIX permissions only');
        }

        Logger::getInstance()->write('hello');
        $perms = fileperms(Logger::getInstance()->getFilePath() . 'easytransac-sdk.txt') & 0777;
        $this->assertSame(0600, $perms);
    }

    public function testExistingLogFileReadableByOthersIsRestricted()
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped('POSIX permissions only');
        }

        $file = Logger::getInstance()->getFilePath() . 'easytransac-sdk.txt';
        file_put_contents($file, '');
        chmod($file, 0666);

        Logger::getInstance()->write('hello');

        clearstatcache();
        $this->assertSame(0600, fileperms($file) & 0777);
        $this->assertStringContainsString('hello', (string) file_get_contents($file));
    }

    public function testSymlinkedLogFileIsRefused()
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped('POSIX only');
        }

        $target = $this->logDir . 'target.txt';
        file_put_contents($target, '');
        symlink($target, $this->logDir . 'easytransac-sdk.txt');

        Logger::getInstance()->write('secret');

        $this->assertSame('', (string) file_get_contents($target));
        unlink($this->logDir . 'easytransac-sdk.txt');
        unlink($target);
    }

    public function testUnwritableLogDirectoryIsSilent()
    {
        Logger::getInstance()->setFilePath('/nonexistent/dir/');
        $this->assertSame(Logger::getInstance(), Logger::getInstance()->write('hello'));
        Logger::getInstance()->setFilePath($this->logDir);
    }

    // ------------------------------------------------------------ Signature

    public function testResponseWithBooleanSignatureIsRejected()
    {
        $result = ['Tid' => 'x', 'Status' => 'captured', 'Amount' => '1.00'];
        $this->mockCallerReturning(json_encode(['Code' => 0, 'Result' => $result, 'Signature' => true]));

        $response = (new DirectPayment())->execute($this->directTransaction());

        $this->assertFalse($response->isSuccess());
        $this->assertFalse($response->isSameSignature());
        $this->assertSame('The signature is incorrect', $response->getErrorMessage());
    }

    /**
     * Regression for PHP 7.4 only, where 0 == "abc..." is true (run by the CI matrix).
     */
    public function testResponseWithZeroSignatureIsRejected()
    {
        // The expected signature for this key starts with a letter: on PHP 7.4, 0 == "df7b..." is true.
        Services::getInstance()->provideAPIKey('a');
        $this->assertSame('d', Security::getSignature(json_decode('{"Tid":"x"}'), 'a')[0]);
        $this->mockCallerReturning(json_encode(['Code' => 0, 'Result' => ['Tid' => 'x'], 'Signature' => 0]));

        $response = (new DirectPayment())->execute($this->directTransaction());

        $this->assertFalse($response->isSuccess());
        $this->assertSame('The signature is incorrect', $response->getErrorMessage());
    }

    public function testResponseWithValidSignatureIsAccepted()
    {
        $result = ['Tid' => 'xCww78db', 'Status' => 'captured', 'Amount' => '1.00'];
        $signature = Security::getSignature(json_decode(json_encode($result)), self::API_KEY);
        $this->mockCallerReturning(json_encode(['Code' => 0, 'Result' => $result, 'Signature' => $signature]));

        $response = (new DirectPayment())->execute($this->directTransaction());

        $this->assertTrue($response->isSuccess());
        $this->assertTrue($response->isSameSignature());
        $this->assertSame('xCww78db', $response->getContent()->getTid());
    }

    public function testVerifySignatureIsStrict()
    {
        $params = ['Tid' => 'a'];
        $valid = Security::getSignature($params, self::API_KEY);

        $this->assertTrue(Security::verifySignature($params, self::API_KEY, $valid));
        $this->assertFalse(Security::verifySignature($params, self::API_KEY, true));
        $this->assertFalse(Security::verifySignature($params, self::API_KEY, 0));
        $this->assertFalse(Security::verifySignature($params, self::API_KEY, null));
        $this->assertFalse(Security::verifySignature($params, self::API_KEY, ''));
        $this->assertFalse(Security::verifySignature($params, self::API_KEY, [$valid]));
        $this->assertFalse(Security::verifySignature($params, 'other-key', $valid));
    }

    /**
     * A non-string signature must be a clean signature failure, not a TypeError from hash_equals().
     */
    public function testNotificationWithNonStringSignatureIsRejected()
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionCode(12);

        PaymentNotification::getContent(
            ['Tid' => 'a', 'Status' => 'captured', 'Signature' => ['x']],
            self::API_KEY
        );
    }

    public function testNotificationWithCaseCollidingKeysIsRejected()
    {
        $signed = ['Tid' => 'T1', 'Status' => 'failed', 'Amount' => '10.00'];
        $signature = Security::getSignature($signed, self::API_KEY);

        $data = [
            'Tid' => 'T1',
            'Status' => 'captured',
            'status' => 'failed',
            'Amount' => '10.00',
            'Signature' => $signature,
        ];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionCode(12);
        PaymentNotification::getContent($data, self::API_KEY);
    }

    public function testNotificationWithFreeFormNestedDataIsAccepted()
    {
        // OptionalData is merchant-supplied and returned as is by the API.
        $data = [
            'Tid' => 'T1',
            'Status' => 'captured',
            'OptionalData' => ['ref' => 'a', 'Ref' => 'b'],
        ];
        $data['Signature'] = Security::getSignature($data, self::API_KEY);

        $this->assertFalse(Security::hasCaseInsensitiveKeyCollision($data));
        $this->assertSame('captured', PaymentNotification::getContent($data, self::API_KEY)->getStatus());
    }

    public function testResponseWithCaseCollidingKeysIsRejected()
    {
        $raw = '{"Tid":"T1","Status":"captured","status":"failed"}';
        $signature = Security::getSignature(json_decode($raw), self::API_KEY);
        $this->mockCallerReturning('{"Code":0,"Result":' . $raw . ',"Signature":"' . $signature . '"}');

        $this->assertFalse((new DirectPayment())->execute($this->directTransaction())->isSuccess());
    }

    public function testLegitimateNotificationIsStillAccepted()
    {
        $data = ['Tid' => 'T1', 'Status' => 'captured', 'Client' => ['Id' => 'c1', 'Email' => 'a@b.c']];
        $data['Signature'] = Security::getSignature($data, self::API_KEY);

        $this->assertSame('captured', PaymentNotification::getContent($data, self::API_KEY)->getStatus());
    }

    public function testKeyFingerprintIsShortAndStable()
    {
        $fp = Security::keyFingerprint(self::API_KEY);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}$/', $fp);
        $this->assertSame($fp, Security::keyFingerprint(self::API_KEY));
        $this->assertStringNotContainsString($fp, self::API_KEY);
    }

    // ------------------------------------------------------------------ TLS

    public function testCurlCallerVerifiesTlsPeerAndHost()
    {
        $options = (new ExposedCurlCaller())->exposedDefaultOptions();

        $this->assertTrue($options[CURLOPT_SSL_VERIFYPEER]);
        $this->assertSame(2, $options[CURLOPT_SSL_VERIFYHOST]);
        $this->assertSame(CURL_SSLVERSION_TLSv1_2, $options[CURLOPT_SSLVERSION]);
        $this->assertArrayNotHasKey(CURLOPT_CAINFO, $options);
    }

    public function testCurlCallerUsesCaBundle()
    {
        $caller = (new ExposedCurlCaller())->setCaBundle(__FILE__);
        $this->assertSame(__FILE__, $caller->exposedDefaultOptions()[CURLOPT_CAINFO]);
    }

    public function testFgcCallerVerifiesTlsPeerAndHost()
    {
        $caller = new ExposedFgcCaller();
        $ssl = $caller->exposedSslOptions();

        $this->assertTrue($ssl['verify_peer']);
        $this->assertTrue($ssl['verify_peer_name']);
        $this->assertFalse($ssl['allow_self_signed']);
        // The low bit is the shared "client" flag: compare protocol bits only.
        $legacy = (STREAM_CRYPTO_METHOD_TLSv1_0_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT) & ~1;
        $this->assertSame(0, $ssl['crypto_method'] & $legacy);
        $this->assertNotSame(0, $ssl['crypto_method'] & STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT & ~1);

        $caller->setCaBundle(__FILE__);
        $this->assertSame(__FILE__, $caller->exposedSslOptions()['cafile']);
    }

    public function testResettingCaBundleToNullIsPropagated()
    {
        $caller = new CurlCaller();
        $caller->setCaBundle(__FILE__);
        Services::getInstance()->setCaller($caller)->setCaBundle(null);

        try {
            $params = ['A' => 'b'];
            Services::getInstance()->setUrl('https://127.0.0.1:1')->call('/x', $params);
        } catch (RuntimeException $e) {
            // Connection refused is expected: only the propagation matters here.
        }
        Services::getInstance()->setEnvironment(Services::ENV_PRODUCTION);

        $this->assertNull($caller->getCaBundle());
    }

    public function testUnreadableCaBundleIsRejected()
    {
        $this->expectException(InvalidArgumentException::class);
        Services::getInstance()->setCaBundle('/nonexistent/cacert.pem');
    }

    public function testServicesPropagatesCaBundleToCaller()
    {
        $caller = $this->getMockBuilder(CurlCaller::class)->getMock();
        $caller->expects($this->once())->method('setCaBundle')->with(__FILE__);
        $caller->method('call')->willReturn('{}');

        Services::getInstance()->setCaller($caller)->setCaBundle(__FILE__);
        $params = ['A' => 'b'];
        Services::getInstance()->call('/test', $params);

        $this->assertSame(__FILE__, Services::getInstance()->getCaBundle());
    }

    /**
     * Real handshakes against hosts serving invalid certificates.
     * Excluded by default (phpunit.xml), run with: vendor/bin/phpunit --group network
     *
     * @group network
     * @dataProvider invalidCertificateHosts
     */
    public function testInvalidCertificatesAreRefused(string $url)
    {
        $caller = new CurlCaller();
        $caller->setTimeout(10);

        try {
            $caller->call($url, ['a' => 'b']);
            $this->fail('TLS verification should have failed for ' . $url);
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('setCaBundle', $e->getMessage());
        }
    }

    public function invalidCertificateHosts(): array
    {
        return [
            'self-signed' => ['https://self-signed.badssl.com/'],
            'expired' => ['https://expired.badssl.com/'],
            'wrong host' => ['https://wrong.host.badssl.com/'],
        ];
    }
}

// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses
class ExposedCurlCaller extends CurlCaller
{
    public function exposedDefaultOptions(): array
    {
        return $this->getDefaultOptions();
    }
}

class ExposedFgcCaller extends FgcCaller
{
    public function exposedSslOptions(): array
    {
        return $this->getSslOptions();
    }
}
