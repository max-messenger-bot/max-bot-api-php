<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Tests\Unit\Model\Response;

use Codeception\Test\Unit;
use MaxMessenger\Bot\Model\Response\ContactAttachmentPayload;
use MaxMessenger\Bot\Model\Response\User;

final class ContactAttachmentPayloadTest extends Unit
{
    public function testEmptyPayload(): void
    {
        $payload = ContactAttachmentPayload::newFromData([]);

        self::assertNull($payload->getHash());
        self::assertNull($payload->getMaxInfo());
        self::assertNull($payload->getMaxInfo());
        self::assertNull($payload->getPhones());
        self::assertNull($payload->getVcfInfo());
    }

    public function testGetMaxInfo(): void
    {
        $payload = ContactAttachmentPayload::newFromData([
            'max_info' => ['user_id' => 200, 'first_name' => 'Иван', 'is_bot' => false],
        ]);

        $user = $payload->getMaxInfo();
        self::assertInstanceOf(User::class, $user);
        self::assertSame(200, $user->getUserId());
        self::assertSame('Иван', $user->getFirstName());
        self::assertSame($user, $payload->getMaxInfo());
    }

    public function testGetPhonesFromVcfInfo(): void
    {
        $vcfInfo = "BEGIN:VCARD\r\nVERSION:3.0\r\nFN:Иван Петров\r\n"
            . "TEL;TYPE=CELL:+7 (900) 123-45-67\r\n"
            . "tel;type=work:8.800.555-35-35\r\n"
            . 'END:VCARD';
        $payload = ContactAttachmentPayload::newFromData(['vcf_info' => $vcfInfo, 'hash' => 'contact-hash']);

        self::assertSame($vcfInfo, $payload->getVcfInfo());
        self::assertSame('contact-hash', $payload->getHash());
        self::assertSame(['+79001234567', '88005553535'], $payload->getPhones());
    }

    public function testGetPhonesFull(): void
    {
        $vcfInfo = "TEL:\nTEL:;ext=42\nitem1.TEL;VALUE=uri:tel:+1 (202) 555-0100;ext=123\nTEL:0,1/2#3";
        $payload = ContactAttachmentPayload::newFromData(['vcf_info' => $vcfInfo]);

        self::assertSame(['+1 (202) 555-0100;ext=123', '0,1/2#3'], $payload->getPhones(full: true));
    }

    public function testGetPhonesIgnoresAmbiguousAndEmptyNumbers(): void
    {
        $vcfInfo = "TEL:123,456\nTEL:123/456\nTEL:123N456\nTEL:123#456\n"
            . "TEL:123+456\nTEL:123\r\n ,456\nTEL:\nTEL:---\nTEL:+ ()\nTEL:;ext=123";

        self::assertNull(ContactAttachmentPayload::newFromData(['vcf_info' => $vcfInfo])->getPhones());
        $payload = ContactAttachmentPayload::newFromData(['vcf_info' => $vcfInfo . "\nTEL:0"]);
        self::assertSame(['0'], $payload->getPhones());
    }

    public function testGetPhonesOmitsExtensions(): void
    {
        $vcfInfo = "item1.TEL;VALUE=uri:tel:+1-202-555-0100;ext=123\r\nTEL:012.345;EXT=67\nTEL:123;456";
        $payload = ContactAttachmentPayload::newFromData(['vcf_info' => $vcfInfo]);

        self::assertSame(['+12025550100', '012345', '123'], $payload->getPhones());
    }

    public function testGetPhonesReadsQuotedParameters(): void
    {
        $payload = ContactAttachmentPayload::newFromData(['vcf_info' => 'TEL;X-LABEL="Home: Main":+12025550100']);

        self::assertSame(['+12025550100'], $payload->getPhones());
        self::assertSame(['+12025550100'], $payload->getPhones(full: true));
    }

    public function testGetPhonesReadsQuotedParametersWithUri(): void
    {
        $vcfInfo = 'item1.TEL;X-LABEL="Home: Main";VALUE=uri:tel:+1-202-555-0100;ext=123';
        $payload = ContactAttachmentPayload::newFromData(['vcf_info' => $vcfInfo]);

        self::assertSame(['+12025550100'], $payload->getPhones());
        self::assertSame(['+1-202-555-0100;ext=123'], $payload->getPhones(full: true));
    }

    public function testGetPhonesWithoutPhones(): void
    {
        $payload = ContactAttachmentPayload::newFromData(['vcf_info' => "BEGIN:VCARD\nFN:Иван\nEND:VCARD"]);

        self::assertNull($payload->getPhones());
    }
}
