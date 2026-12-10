<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Tests\Unit;

use Codeception\Test\Unit;
use MaxMessenger\Bot\Exception\AccessTokenException;
use MaxMessenger\Bot\Exception\MaxSignValidator\DataExpiredException;
use MaxMessenger\Bot\Exception\MaxSignValidator\EmptyDataException;
use MaxMessenger\Bot\Exception\MaxSignValidator\InvalidDataException;
use MaxMessenger\Bot\Exception\MaxSignValidator\InvalidHashException;
use MaxMessenger\Bot\Exception\MaxSignValidator\MaxSignValidatorException;
use MaxMessenger\Bot\Exception\MaxSignValidator\ModelValidationException;
use MaxMessenger\Bot\MaxApiClient;
use MaxMessenger\Bot\MaxApiConfig;
use MaxMessenger\Bot\Model\Enum\ChatType;
use MaxMessenger\Bot\Model\MiniApp\InitData;
use MaxMessenger\Bot\Model\MiniApp\InitDataChat;
use MaxMessenger\Bot\Model\MiniApp\WebAppParams;
use MaxMessenger\Bot\Support\MaxSignValidator;

use function http_build_query;
use function rawurlencode;
use function str_replace;

final class MaxApiClientMiniAppTest extends Unit
{
    public function testAllowsEmptyChatType(): void
    {
        $chat = new InitDataChat(['id' => 456, 'type' => '']);

        self::assertTrue($chat->isValid());
        self::assertSame('', $chat->getTypeRaw());
        self::assertNull($chat->getType());
    }

    public function testAllowsSignedAppDataWithoutUserOnlyWhenDataValidationIsDisabled(): void
    {
        $authDate = '1771409719';
        $hash = '71d1371a1ebeb44c6f3fd9771254788578f559c35b05e6e8764eda1c96036b92';
        $appData = "auth_date=$authDate&hash=$hash";
        $modifiedAppData = $appData . '&start_param=modified';
        $url = 'https://example.com/#WebAppData=' . rawurlencode($appData);
        $validator = new MaxSignValidator('test-token');

        self::assertValidationThrows(
            ModelValidationException::class,
            fn() => $validator->validateAppData($appData, maxAge: PHP_INT_MAX),
        );
        self::assertValidationThrows(
            ModelValidationException::class,
            fn() => $validator->validateAppDataFromUrl($url, maxAge: PHP_INT_MAX),
        );
        self::assertValidationThrows(
            InvalidHashException::class,
            fn() => $validator->validateAppData($modifiedAppData, maxAge: PHP_INT_MAX, validateData: false),
        );

        $data = $validator->validateAppData($appData, maxAge: PHP_INT_MAX, validateData: false);
        $dataFromUrl = $validator->validateAppDataFromUrl($url, maxAge: PHP_INT_MAX, validateData: false);
        self::assertInstanceOf(InitData::class, $data);
        self::assertInstanceOf(WebAppParams::class, $dataFromUrl);
        self::assertSame(['auth_date' => $authDate, 'hash' => $hash], $data->getRawData());
        self::assertSame($data->getRawData(), $dataFromUrl->getWebAppData()->getRawData());
        self::assertNull($dataFromUrl->getWebAppPlatform());
        self::assertNull($dataFromUrl->getWebAppVersion());
        self::assertNull($dataFromUrl->getWebAppDeviceName());
    }

    public function testRejectsDuplicateParametersInLaunchUrlFragment(): void
    {
        $authDate = '1771409719';
        $user = '{"id":123,"first_name":"Alex"}';
        $params = [
            'auth_date' => $authDate,
            'hash' => 'f2a4fdb383c3364e01abdb9ba528b002e9445d27edffd9322e9925a167375b42',
            'user' => $user,
        ];
        $originalWebAppData = http_build_query($params);
        $webAppData = rawurlencode($originalWebAppData);
        $url = 'https://example.com/#WebAppData=' . $webAppData
            . '&WebAppPlatform=web&WebAppVersion=26.2.8&WebAppDeviceName=Test%20Device&other=1';
        $validator = new MaxSignValidator('test-token');

        $data = $validator->validateAppDataFromUrl($url, maxAge: PHP_INT_MAX);
        self::assertInstanceOf(WebAppParams::class, $data);
        self::assertSame($originalWebAppData, $data['WebAppData']);
        self::assertSame($params, $data['_parsedWebAppData']);
        self::assertSame($params, $data->getWebAppData()->getRawData());
        self::assertSame('web', $data->getWebAppPlatform());
        self::assertSame('26.2.8', $data->getWebAppVersion());
        self::assertSame('Test Device', $data->getWebAppDeviceName());
        self::assertSame('1', $data['other']);
        foreach (['&WebAppData=' . $webAppData, '&%57ebAppData=' . $webAppData, '&other=1&other=2'] as $suffix) {
            self::assertValidationThrows(
                InvalidDataException::class,
                fn() => $validator->validateAppDataFromUrl($url . $suffix, maxAge: PHP_INT_MAX),
            );
        }
        self::assertValidationThrows(
            EmptyDataException::class,
            fn() => $validator->validateAppDataFromUrl('https://example.com/#WebAppPlatform=web'),
        );
    }

    public function testRejectsExpiredAppDataFromLaunchUrl(): void
    {
        $authDate = '1771409719';
        $user = '{"id":123,"first_name":"Alex"}';
        $hash = 'f2a4fdb383c3364e01abdb9ba528b002e9445d27edffd9322e9925a167375b42';
        $webAppData = rawurlencode(http_build_query(['auth_date' => $authDate, 'hash' => $hash, 'user' => $user]));
        $url = 'https://example.com/#WebAppData=' . $webAppData;
        $validator = new MaxSignValidator('test-token');

        foreach ([true, false] as $validateData) {
            self::assertValidationThrows(
                DataExpiredException::class,
                fn() => $validator->validateAppDataFromUrl($url, validateData: $validateData),
            );
        }
        self::assertInstanceOf(WebAppParams::class, $validator->validateAppDataFromUrl($url, maxAge: PHP_INT_MAX));
    }

    public function testRejectsInvalidAppDataFieldTypes(): void
    {
        $valid = [
            'auth_date' => '1796688000',
            'hash' => 'hash',
            'user' => '{"id":123,"first_name":"Alex"}',
        ];

        foreach ([
            ['auth_date' => 1796688000],
            ['hash' => 1],
            ['user' => ['id' => 123, 'first_name' => 'Alex']],
            ['chat' => null],
            ['ip' => false],
            ['query_id' => 1],
            ['query_id' => null],
            ['start_param' => []],
        ] as $invalid) {
            self::assertFalse((new InitData($invalid + $valid))->isValid());
        }

        self::assertTrue((new InitData($valid))->isValid());
    }

    public function testRejectsInvalidAuthDateLength(): void
    {
        $validator = new MaxSignValidator('test-token');
        $user = '{"id":123,"first_name":"Alex"}';

        foreach ([
            ['999999999', '1e4536236c1c57640baf62ac6f7eb7d69d6440d399d0ede1059e46298159f77f'],
            ['10000000000', '8b1ee2f4cca5a478dbbd5e016152af1c9e3d686bb358b6951c301963a9599440'],
        ] as [$authDate, $hash]) {
            $appData = http_build_query(['auth_date' => $authDate, 'hash' => $hash, 'user' => $user]);

            self::assertValidationThrows(
                DataExpiredException::class,
                fn() => $validator->validateAppData($appData, maxAge: PHP_INT_MAX),
            );
        }
    }

    public function testRejectsLineBreaksInInitDataValues(): void
    {
        $validator = (new MaxApiClient('test-token'))->getSignValidator();
        $hashes = [
            "\n" => 'af8babb1ae8ba416f2691e7f9d0a49d1682dfdd731888d12cde1eef78edcaeb8',
            "\r" => 'b586c9344ee12e3c4036e372f5986b205057cdc4d38f20f6ae8507efeb63c571',
        ];

        foreach ($hashes as $lineBreak => $hash) {
            $initData = http_build_query([
                'auth_date' => '1771409719',
                'hash' => $hash,
                'start_param' => "first{$lineBreak}second",
                'user' => '{"id":123,"first_name":"Alex"}',
            ]);

            self::assertValidationThrows(
                InvalidDataException::class,
                fn() => $validator->validateAppData($initData, maxAge: PHP_INT_MAX),
            );
        }
    }

    public function testRejectsMalformedOrIncompleteNestedAppData(): void
    {
        $authDate = '1771409719';
        $validator = new MaxSignValidator('test-token');
        $validUser = '{"id":123,"first_name":"Alex"}';
        $validChat = '{"id":456,"type":"CHAT"}';

        foreach ([
            [
                '{"first_name":"Alex"}',
                $validChat,
                '8158cb47eafcf873a6cc85df0e4f613d9848a37156e7530eceda7aa186cbf989',
            ],
            ['{"id":123}', $validChat, '76e9e8d403d69bdcdab84f2335835af0ef3f3ce4410340654ae7253408c5ea05'],
            [
                '{"id":123,"first_name":null}',
                $validChat,
                '464de1ca9075b1052b61fc4976432a3939626cce9f1a300a954664055d2ff23a',
            ],
            [
                '{"id":"123","first_name":"Alex"}',
                $validChat,
                '15b2fe42cebba332c913b70d446f70f9d1dad9eb81c8c85681a74f4984e8c124',
            ],
            [
                '{"id":123,"first_name":42}',
                $validChat,
                '468dcc741e8e68d87ffc6d5d748df8eb73a85caa2b02174c943df7746194335c',
            ],
            [
                '{"id":123,"first_name":""}',
                $validChat,
                '3483088f53a952d070439c5c72e0efc7f8bb8b7ebceff046a05b73451e8d5cda',
            ],
            [
                '{"id":123,"first_name":"Alex","last_name":false}',
                $validChat,
                '1ffceb2103c862ca7bb8f1acf0ef3f859536549e02b8631dccc9a17b47e71b98',
            ],
            [
                '{"id":123,"first_name":"Alex","username":false}',
                $validChat,
                'df28db2990cbe5ce3d9394c48142d5409cc87f9862e3366095116683da7740fc',
            ],
            [
                '{"id":123,"first_name":"Alex","language_code":[]}',
                $validChat,
                'ee0f5052370a9ce4c5dbdaa8ca7e304c5f4620b2fb1389d1e8ef27d4e62586d0',
            ],
            [
                '{"id":123,"first_name":"Alex","photo_url":1}',
                $validChat,
                '581754cfc876c9d53f4ea48079ec8bba651475d0bed80ffb804529feea1f9be8',
            ],
            ['{', $validChat, '72ff57f12c20b6f270413b7312bb823910273235030a329baa3d445df5df9fac'],
            [$validUser, '{"type":"CHAT"}', '0a2ac00a25eb1d568031bba5c4eb12837b49f41c9b896614908077f6b0b56f56'],
            [$validUser, '{"id":456}', '4c36f14ac7d5a924889ee7a82330d0b3c841dc1c4746417cc8e18eeae17aab26'],
            [
                $validUser,
                '{"id":"456","type":"CHAT"}',
                '692a746e06e6c8e4f1e97bc8c6565eb812b9e22c4126412a84037ef31bf259c3',
            ],
            [
                $validUser,
                '{"id":456,"type":false}',
                'ff019c05905330478f40081a7870c8e536e708e8578bd7fd0ac8bedd31b87abf',
            ],
            [$validUser, 'null', 'f7a0dbd0b9b59617850cbad59ed921a76da0388e2b5c94ded5f8c82a8715cebe'],
        ] as [$user, $chat, $hash]) {
            $appData = http_build_query(['auth_date' => $authDate, 'chat' => $chat, 'user' => $user, 'hash' => $hash]);
            $url = 'https://example.com/#WebAppData=' . rawurlencode($appData);

            self::assertValidationThrows(
                ModelValidationException::class,
                fn() => $validator->validateAppData($appData, maxAge: PHP_INT_MAX),
            );
            self::assertValidationThrows(
                ModelValidationException::class,
                fn() => $validator->validateAppDataFromUrl($url, maxAge: PHP_INT_MAX),
            );
            self::assertInstanceOf(
                InitData::class,
                $validator->validateAppData($appData, maxAge: PHP_INT_MAX, validateData: false),
            );
        }
    }

    public function testThrowsWhenCreatingSignValidatorWithoutAccessToken(): void
    {
        $client = new MaxApiClient(new MaxApiConfig());

        $this->expectException(AccessTokenException::class);

        $client->getSignValidator();
    }

    public function testValidatesEncodedInitData(): void
    {
        $validator = (new MaxApiClient('test-token'))->getSignValidator();
        $authDate = 1771409719;
        $user = '{"id":123,"first_name":"MAX & Co = +%","username":"","photo_url":""}';
        $hash = '2118a92850c8daac5a19d1521d7cca4931127eed7b29bda3624fbc252758e4bc';
        $initData = 'user=' . rawurlencode($user) . "&hash=$hash&auth_date=$authDate&start_param=welcome";

        $data = $validator->validateAppData($initData, maxAge: PHP_INT_MAX);

        self::assertNotNull($data);
        self::assertSame($authDate, $data->getAuthDate());
        self::assertNull($data->getChat());
        self::assertNull($data->getIp());
        self::assertSame('', $data->getQueryId());
        self::assertSame(123, $data->getUser()->getId());
        self::assertSame('MAX & Co = +%', $data->getUser()->getFirstName());
        self::assertNull($data->getUser()->getPhotoUrl());
        self::assertNull($data->getUser()->getUsername());
        self::assertSame('welcome', $data->getStartParam());
        self::assertValidationThrows(
            DataExpiredException::class,
            fn() => $validator->validateAppData($initData, maxAge: 30),
        );
        self::assertValidationThrows(
            InvalidHashException::class,
            fn() => $validator->validateAppData(str_replace('%3A123%2C', '%3A124%2C', $initData), maxAge: PHP_INT_MAX),
        );
        foreach (["&hash=$hash", '&start_param=welcome'] as $suffix) {
            self::assertValidationThrows(
                InvalidDataException::class,
                fn() => $validator->validateAppData($initData . $suffix, maxAge: PHP_INT_MAX),
            );
        }
    }

    public function testValidatesInitDataWithOptionalFields(): void
    {
        $validator = (new MaxApiClient('test-token'))->getSignValidator();
        $hash = '7439420e81c84e56d787e9099147f2c81bf432907338c732b597c8ac83ce94e8';
        $initData = http_build_query([
            'auth_date' => '1771409719',
            'chat' => '{"id":456,"type":"CHAT"}',
            'hash' => $hash,
            'ip' => '192.0.2.1',
            'query_id' => 'test-query',
            'user' => '{"id":123,"first_name":"Alex","last_name":"Smith","username":"alex",'
                . '"language_code":"ru","photo_url":"https://example.com/photo.jpg"}',
        ]);

        self::assertValidationThrows(DataExpiredException::class, fn() => $validator->validateAppData($initData));

        $data = $validator->validateAppData($initData, maxAge: PHP_INT_MAX);

        self::assertNotNull($data);
        self::assertSame($hash, $data->getHash());
        // Имена параметров входят в строку подписи без URL-декодирования.
        self::assertValidationThrows(
            InvalidHashException::class,
            fn() => $validator->validateAppData(str_replace('&user=', '&%75ser=', $initData), maxAge: PHP_INT_MAX),
        );
        self::assertSame('192.0.2.1', $data->getIp());
        self::assertSame('test-query', $data->getQueryId());

        $chat = $data->getChat();
        self::assertNotNull($chat);
        self::assertSame(456, $chat->getId());
        self::assertSame(ChatType::Chat, $chat->getType());
        self::assertSame('CHAT', $chat->getTypeRaw());

        $user = $data->getUser();
        self::assertSame('ru', $user->getLanguageCode());
        self::assertSame('Smith', $user->getLastName());
        self::assertSame('https://example.com/photo.jpg', $user->getPhotoUrl());
        self::assertSame('alex', $user->getUsername());
    }

    public function testValidatesPhoneSignatureForTheSpecifiedUser(): void
    {
        $validator = (new MaxApiClient('test-token'))->getSignValidator();
        $phone = '+79990000000';
        $authDate = '1771409719418';
        $hashes = [
            'a5875fea20bebebf707c5cbbb0ff5e81eaaf42d7beba21212568bd195be35152',
            'A5875FEA20BEBEBF707C5CBBB0FF5E81EAAF42D7BEBA21212568BD195BE35152',
            'pYdf6iC+vr9wfFy7sP9egeqvQte+uiEhJWi9GVvjUVI=',
            'pYdf6iC+vr9wfFy7sP9egeqvQte+uiEhJWi9GVvjUVI',
            'pYdf6iC-vr9wfFy7sP9egeqvQte-uiEhJWi9GVvjUVI=',
            'pYdf6iC-vr9wfFy7sP9egeqvQte-uiEhJWi9GVvjUVI',
        ];

        foreach ($hashes as $hash) {
            $validator->validatePhoneNumber($phone, $authDate, 123, $hash, maxAge: PHP_INT_MAX);
            self::assertValidationThrows(
                DataExpiredException::class,
                fn() => $validator->validatePhoneNumber($phone, $authDate, 123, $hash),
            );
            foreach ([[$phone, 124], ['+79990000001', 123]] as [$wrongPhone, $userId]) {
                self::assertValidationThrows(
                    InvalidHashException::class,
                    fn() => $validator->validatePhoneNumber($wrongPhone, $authDate, $userId, $hash, PHP_INT_MAX),
                );
            }
        }
    }

    /**
     * @param class-string<MaxSignValidatorException> $expectedException
     * @param callable(): mixed $validate
     */
    private static function assertValidationThrows(string $expectedException, callable $validate): void
    {
        try {
            $validate();
        } catch (MaxSignValidatorException $exception) {
            self::assertSame($expectedException, $exception::class);

            return;
        }

        self::fail('Expected ' . $expectedException);
    }
}
