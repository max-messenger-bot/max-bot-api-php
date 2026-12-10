<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Tests\Unit;

use Codeception\Test\Unit;
use MaxMessenger\Bot\Exception\AccessTokenException;
use MaxMessenger\Bot\Exception\MaxSignValidator\EmptyDataException;
use MaxMessenger\Bot\Exception\MaxSignValidator\InvalidHashException;
use MaxMessenger\Bot\Exception\MaxSignValidator\MaxSignValidatorException;
use MaxMessenger\Bot\MaxApiClient;
use MaxMessenger\Bot\MaxApiConfig;
use MaxMessenger\Bot\Model\Response\ContactAttachmentPayload;
use MaxMessenger\Bot\Support\MaxSignValidator;

use function str_replace;

final class MaxApiClientContactHashTest extends Unit
{
    public function testAcceptsEscapedAndNormalizedLineEndings(): void
    {
        $this->expectNotToPerformAssertions();
        $validator = (new MaxApiClient('test-token'))->getSignValidator();
        $crlf = "BEGIN:VCARD\r\nTEL:79990000000\r\nEND:VCARD\r\n";
        $escaped = str_replace("\r\n", '\\r\\n', $crlf);
        $crlfHash = 'ce800da5c502610373dc9c74773bda339e57cc1fd3b96888a2784dfac6976637';
        $lfHash = 'fc833a3d5f818adde2e77e10b6c7cd42a08a3eaa171fb95f614f733060083aca';

        $vcfVariants = [
            [$escaped, $crlfHash],
            [$escaped, $lfHash],
            [$crlf, $lfHash],
        ];

        foreach ($vcfVariants as [$receivedVcf, $hash]) {
            $validator->validateContactAttachmentHash($receivedVcf, $hash);
        }
    }

    public function testAcceptsHexAndBase64Signatures(): void
    {
        $this->expectNotToPerformAssertions();
        $validator = (new MaxApiClient('test-token-0'))->getSignValidator();
        $vcf = "BEGIN:VCARD\r\nTEL;TYPE=cell:79990000000\r\nEND:VCARD\r\n";

        $hashes = [
            '17ccee4d1135aae9d2495167545593d914aacfd047d09ff49b24439cf8f2f2dd',
            '17CCEE4D1135AAE9D2495167545593D914AACFD047D09FF49B24439CF8F2F2DD',
            'F8zuTRE1qunSSVFnVFWT2RSqz9BH0J/0myRDnPjy8t0=',
            'F8zuTRE1qunSSVFnVFWT2RSqz9BH0J/0myRDnPjy8t0',
            'F8zuTRE1qunSSVFnVFWT2RSqz9BH0J_0myRDnPjy8t0=',
            'F8zuTRE1qunSSVFnVFWT2RSqz9BH0J_0myRDnPjy8t0',
        ];

        foreach ($hashes as $hash) {
            $validator->validateContactAttachmentHash($vcf, $hash);
        }
    }

    public function testAcceptsZeroAsNonEmptyAccessToken(): void
    {
        $this->expectNotToPerformAssertions();
        $validator = (new MaxApiClient('0'))->getSignValidator();
        $vcf = "BEGIN:VCARD\nTEL:79990000000\nEND:VCARD\n";
        $hash = 'd55d316156c6532493fcaed0eafa4dfb0b581eb35b297063cbc768495bb41f85';

        $validator->validateContactAttachmentHash($vcf, $hash);
    }

    public function testDeprecatedMethodReturnsFalseWithoutAccessToken(): void
    {
        $client = new MaxApiClient(new MaxApiConfig());
        $payload = ContactAttachmentPayload::newFromData([
            'vcf_info' => "BEGIN:VCARD\nTEL:79990000000\nEND:VCARD\n",
            'hash' => 'fc833a3d5f818adde2e77e10b6c7cd42a08a3eaa171fb95f614f733060083aca',
        ]);

        /** @psalm-suppress DeprecatedMethod Проверяем обратную совместимость. */
        self::assertFalse($client->validateContactAttachmentHash($payload));
    }

    public function testDeprecatedMethodValidatesContactAttachmentHash(): void
    {
        $client = new MaxApiClient('test-token');
        $vcf = "BEGIN:VCARD\nTEL:79990000000\nEND:VCARD\n";
        $payload = ContactAttachmentPayload::newFromData([
            'vcf_info' => $vcf,
            'hash' => 'fc833a3d5f818adde2e77e10b6c7cd42a08a3eaa171fb95f614f733060083aca',
        ]);

        /** @psalm-suppress DeprecatedMethod Проверяем обратную совместимость. */
        self::assertTrue($client->validateContactAttachmentHash($payload));
    }

    public function testRejectsMissingOrInvalidSignature(): void
    {
        $validator = (new MaxApiClient('test-token'))->getSignValidator();
        $vcf = "BEGIN:VCARD\nTEL:79990000000\nEND:VCARD\n";
        $hash = 'fc833a3d5f818adde2e77e10b6c7cd42a08a3eaa171fb95f614f733060083aca';

        $invalidData = [
            [$vcf, '', EmptyDataException::class],
            ['', $hash, EmptyDataException::class],
            [$vcf, 'invalid', InvalidHashException::class],
            [$vcf, '3aef29422a9e9148988628eddd34cb02b2b3116dc4b858c125bdb1f18b6e1250', InvalidHashException::class],
            [str_replace('79990000000', '79990000001', $vcf), $hash, InvalidHashException::class],
        ];

        foreach ($invalidData as [$vcfInfo, $invalidHash, $expectedException]) {
            try {
                $validator->validateContactAttachmentHash($vcfInfo, $invalidHash);
            } catch (MaxSignValidatorException $exception) {
                self::assertSame($expectedException, $exception::class);

                continue;
            }

            self::fail('Expected ' . $expectedException);
        }
    }

    public function testSignatureValidatorRejectsEmptyAccessToken(): void
    {
        $this->expectException(AccessTokenException::class);

        /** @psalm-suppress InvalidArgument Проверяем нарушение контракта конструктора. */
        new MaxSignValidator('');
    }

    public function testThrowsWhenValidatingContactWithoutAccessToken(): void
    {
        $client = new MaxApiClient(new MaxApiConfig());

        $this->expectException(AccessTokenException::class);

        $client->getSignValidator()->validateContactAttachmentHash(
            "BEGIN:VCARD\nTEL:79990000000\nEND:VCARD\n",
            'test-hash',
        );
    }
}
