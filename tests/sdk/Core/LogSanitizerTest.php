<?php

use EasyTransac\Core\LogSanitizer;
use EasyTransac\Entities\CreditCard;
use PHPUnit\Framework\TestCase;

class LogSanitizerTest extends TestCase
{
    private const PAN = '4539527688361959';

    public function testMasksCardNumberKeepingLastFour()
    {
        $out = LogSanitizer::sanitize(['CardNumber' => self::PAN]);
        $this->assertSame('************1959', $out['CardNumber']);
    }

    public function testRedactsCvvWhateverTheKeyCase()
    {
        $out = LogSanitizer::sanitize(['CardCVV' => '123', 'cvv' => '456', 'card_cvc' => '789']);
        $this->assertSame(LogSanitizer::REDACTED, $out['CardCVV']);
        $this->assertSame(LogSanitizer::REDACTED, $out['cvv']);
        $this->assertSame(LogSanitizer::REDACTED, $out['card_cvc']);
    }

    public function testMasksIban()
    {
        $out = LogSanitizer::sanitize(['Iban' => 'FR76 3000 6000 0112 3456 7890 189']);
        $this->assertSame(str_repeat('*', 23) . '0189', $out['Iban']);
    }

    public function testMasksPayoutAccountNumbers()
    {
        $out = LogSanitizer::sanitize([
            'AccountNumber' => 'FR7630006000011234567890189',
            'VirtualIban' => 'FR7612345678901234',
        ]);
        $this->assertSame(str_repeat('*', 23) . '0189', $out['AccountNumber']);
        $this->assertSame(str_repeat('*', 14) . '1234', $out['VirtualIban']);
    }

    public function testRedactsSecrets()
    {
        $out = LogSanitizer::sanitize(['ApiKey' => 'secret', 'EASYTRANSAC-API-KEY' => 'secret', 'Password' => 'p']);
        $this->assertSame(LogSanitizer::REDACTED, $out['ApiKey']);
        $this->assertSame(LogSanitizer::REDACTED, $out['EASYTRANSAC-API-KEY']);
        $this->assertSame(LogSanitizer::REDACTED, $out['Password']);
    }

    public function testKeepsNonSensitiveFields()
    {
        $in = ['Amount' => 100, 'Tid' => 'xCww78db', 'Signature' => 'abc', 'Status' => 'captured', 'Live' => true];
        $this->assertSame($in, LogSanitizer::sanitize($in));
    }

    public function testSanitizesNestedArraysAndStdClass()
    {
        $json = json_decode('{"Code":0,"Result":{"Client":{"CardNumber":"' . self::PAN . '","CardCVV":"123"}}}');
        $out = LogSanitizer::sanitize($json);
        $this->assertSame('************1959', $out['Result']['Client']['CardNumber']);
        $this->assertSame(LogSanitizer::REDACTED, $out['Result']['Client']['CardCVV']);
    }

    public function testSanitizesJsonStrings()
    {
        $raw = '{"Code":0,"Result":{"CardNumber":"' . self::PAN . '","CardCVV":"123","Url":"https://x.y/z"}}';
        $out = LogSanitizer::sanitize($raw);
        $this->assertIsString($out);
        $this->assertStringNotContainsString(self::PAN, $out);
        $this->assertStringNotContainsString('"123"', $out);
        $this->assertStringContainsString('https://x.y/z', $out);
    }

    public function testSanitizesEntities()
    {
        $card = (new CreditCard())->setNumber(self::PAN)->setCVV('123')->setMonth('10');
        $out = LogSanitizer::sanitize($card);
        $this->assertSame('************1959', $out['CardNumber']);
        $this->assertSame(LogSanitizer::REDACTED, $out['CardCVV']);
        $this->assertSame('10', $out['CardMonth']);
    }

    public function testUnknownObjectsAreNotDumped()
    {
        $obj = new ArrayObject(['CardNumber' => self::PAN]);
        $this->assertSame('[object ArrayObject]', LogSanitizer::sanitize($obj));
    }

    public function testMasksLuhnValidNumbersInFreeText()
    {
        $out = LogSanitizer::sanitize('card=' . self::PAN . ' ok');
        $this->assertSame('card=************1959 ok', $out);
    }

    public function testMasksCardNumbersWrittenWithSeparators()
    {
        $this->assertSame('pan ************1959', LogSanitizer::sanitize('pan 4539 5276 8836 1959'));
        $this->assertSame('pan ************1959', LogSanitizer::sanitize('pan 4539-5276-8836-1959'));
    }

    public function testMasksCardNumberSentAsJsonNumber()
    {
        $out = LogSanitizer::sanitize('{"Number":' . self::PAN . ',"Amount":100}');
        $this->assertStringNotContainsString(self::PAN, $out);
        $this->assertStringContainsString('"Amount":100', $out);
    }

    public function testSanitizesJsonWithUtf8Bom()
    {
        $out = LogSanitizer::sanitize("\xEF\xBB\xBF" . '{"CardCVV":"123","Tid":"x"}');
        $this->assertStringNotContainsString('"123"', $out);
        $this->assertStringContainsString('"Tid":"x"', $out);
    }

    public function testMasksSensitivePairsInQueryStrings()
    {
        $out = LogSanitizer::sanitize('Amount=100&CardCVV=123&Iban=FR7630006000011234567890189&api_key=secret');
        $this->assertSame(
            'Amount=100&CardCVV=' . LogSanitizer::REDACTED
            . '&Iban=***********************0189&api_key=' . LogSanitizer::REDACTED,
            $out
        );
    }

    public function testMasksQuotedKeysInUndecodableJson()
    {
        // Invalid UTF-8: json_decode() fails, the text fallback must still mask quoted keys.
        $out = LogSanitizer::sanitize("{\"CardCVV\":\"777\",\"Name\":\"\xC3\x28\"}");
        $this->assertStringNotContainsString('777', $out);
    }

    public function testMasksTokensAndCardAlias()
    {
        $out = LogSanitizer::sanitize([
            'Token' => 'tok_abcdefghijklmnop1234',
            'SESSION_TOKEN' => 'sess_abcdefghijkl5678',
            'Alias' => '412J33',
        ]);
        $this->assertSame(str_repeat('*', strlen('tok_abcdefghijklmnop1234') - 4) . '1234', $out['Token']);
        $this->assertSame(str_repeat('*', strlen('sess_abcdefghijkl5678') - 4) . '5678', $out['SESSION_TOKEN']);
        $this->assertSame(LogSanitizer::REDACTED, $out['Alias']);
    }

    public function testLogMessagesOfTheSdkAreKept()
    {
        $msg = 'Used API key fingerprint: 1a2b3c4d';
        $this->assertSame($msg, LogSanitizer::sanitize($msg));
        $msg = 'Missing session token in Drop-in response';
        $this->assertSame($msg, LogSanitizer::sanitize($msg));
    }

    public function testKeepsNonLuhnDigitSequencesInFreeText()
    {
        // 16 digits failing the Luhn check, e.g. an order reference.
        $this->assertSame('order 1234567812345678', LogSanitizer::sanitize('order 1234567812345678'));
        // Short numbers (phone, amount) are never touched.
        $this->assertSame('0388000000 18.00', LogSanitizer::sanitize('0388000000 18.00'));
    }

    public function testScalarsPassThrough()
    {
        $this->assertSame(42, LogSanitizer::sanitize(42));
        $this->assertNull(LogSanitizer::sanitize(null));
        $this->assertTrue(LogSanitizer::sanitize(true));
    }
}
