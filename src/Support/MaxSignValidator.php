<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Support;

use MaxMessenger\Bot\Exception\AccessTokenException;
use MaxMessenger\Bot\Exception\MaxSignValidator\DataExpiredException;
use MaxMessenger\Bot\Exception\MaxSignValidator\EmptyDataException;
use MaxMessenger\Bot\Exception\MaxSignValidator\InvalidDataException;
use MaxMessenger\Bot\Exception\MaxSignValidator\InvalidHashException;
use MaxMessenger\Bot\Exception\MaxSignValidator\ModelValidationException;
use MaxMessenger\Bot\Model\MiniApp\InitData;
use MaxMessenger\Bot\Model\MiniApp\WebAppParams;
use SensitiveParameter;
use SensitiveParameterValue;

use function array_unique;
use function base64_encode;
use function bin2hex;
use function explode;
use function hash_equals;
use function hash_hmac;
use function implode;
use function ksort;
use function parse_url;
use function preg_match;
use function rtrim;
use function str_replace;
use function str_starts_with;
use function strlen;
use function strpbrk;
use function strpos;
use function strtolower;
use function strtr;
use function substr;
use function time;
use function urldecode;

/**
 * Проверяет подписи данных, полученных от МАКС.
 */
final readonly class MaxSignValidator
{
    /**
     * @var SensitiveParameterValue<non-empty-string>
     */
    private SensitiveParameterValue $accessToken;

    /**
     * Создаёт валидатор подписей для бота.
     *
     * @param non-empty-string $accessToken Токен доступа к API Max.
     * @throws AccessTokenException Если токен пуст.
     */
    public function __construct(#[SensitiveParameter] string $accessToken)
    {
        /** @psalm-suppress TypeDoesNotContainType Токен может поступить извне. */
        if ($accessToken === '') {
            throw new AccessTokenException();
        }

        $this->accessToken = new SensitiveParameterValue($accessToken);
    }

    /**
     * Проверяет подпись и срок действия стартовых данных мини-приложения.
     *
     * @param string $appData Строка стартовых параметров.
     * @param positive-int $maxAge Допустимый возраст данных в секундах. По умолчанию один час.
     * @param bool $validateData Проверять обязательные поля модели, включая поля `user` и переданного `chat`.
     *     Подпись и срок действия проверяются всегда.
     * @throws DataExpiredException Если `auth_date` имеет неверный формат или срок действия данных истёк.
     * @throws EmptyDataException Если строка стартовых параметров пуста.
     * @throws InvalidDataException Если параметры имеют неверный формат, повторяются или отсутствует обязательное поле.
     * @throws InvalidHashException Если хеш не совпал с вычисленным.
     * @throws ModelValidationException Если проверка модели включена и данные ей не соответствуют.
     * @link https://dev.max.ru/docs/webapps/validation/ Алгоритм проверки подписи `initData`.
     */
    public function validateAppData(string $appData, int $maxAge = 3600, bool $validateData = true): InitData
    {
        if ($appData === '') {
            throw new EmptyDataException();
        }

        $params = [];
        foreach (explode('&', $appData) as $pair) {
            $idx = strpos($pair, '=');
            if ($idx === false || $idx === 0) {
                throw new InvalidDataException();
            }
            $key = substr($pair, 0, $idx);
            if (isset($params[$key])) {
                throw new InvalidDataException();
            }
            $params[$key] = urldecode(substr($pair, $idx + 1));
        }

        if (!isset($params['auth_date'], $params['hash'])) {
            throw new InvalidDataException();
        }

        ksort($params, SORT_STRING);

        $lines = [];
        foreach ($params as $key => $value) {
            if ($key === 'hash') {
                continue;
            }

            $line = $key . '=' . $value;
            if (strpbrk($line, "\r\n") !== false) {
                throw new InvalidDataException();
            }

            $lines[] = $line;
        }
        $launchParams = implode("\n", $lines);
        /** @psalm-suppress TaintedInput `WebAppData` — публичная константа протокола МАКС. */
        $secretKeyBytes = hash_hmac('sha256', $this->accessToken->getValue(), 'WebAppData', true);
        $signature = hash_hmac('sha256', $launchParams, $secretKeyBytes, true);

        if (!hash_equals(bin2hex($signature), $params['hash'])) {
            throw new InvalidHashException();
        }

        $authDate = $params['auth_date'];

        if (preg_match('/^\d{10}$/D', $authDate) !== 1 || time() - (int) $authDate > $maxAge) {
            throw new DataExpiredException();
        }

        $initData = new InitData($params);

        return !$validateData || $initData->isValid()
            ? $initData
            : throw new ModelValidationException();
    }

    /**
     * Проверяет подпись и срок действия стартовых данных мини-приложения из фрагмента URL.
     *
     * @param string $url URL запуска мини-приложения.
     * @param positive-int $maxAge Допустимый возраст данных в секундах. По умолчанию один час.
     * @param bool $validateData Проверять обязательные поля модели, включая поля `user` и переданного `chat`.
     *     Подпись и срок действия проверяются всегда.
     * @throws DataExpiredException Если `auth_date` имеет неверный формат или срок действия данных истёк.
     * @throws EmptyDataException Если параметр `WebAppData` отсутствует или пуст.
     * @throws InvalidDataException Если во фрагменте повторяются параметры или `WebAppData` имеет неверную структуру.
     * @throws InvalidHashException Если хеш не совпал с вычисленным.
     * @throws ModelValidationException Если проверка модели включена и данные ей не соответствуют.
     * @link https://dev.max.ru/docs/webapps/validation/ Извлечение `WebAppData` из фрагмента URL.
     */
    public function validateAppDataFromUrl(
        string $url,
        int $maxAge = 3600,
        bool $validateData = true,
    ): WebAppParams {
        $fragment = (string) parse_url($url, PHP_URL_FRAGMENT);
        $fragmentParams = [];
        foreach (explode('&', $fragment) as $pair) {
            if ($pair === '') {
                continue;
            }

            $idx = strpos($pair, '=');

            $key = ($idx !== false && $idx > 0)
                ? urldecode(substr($pair, 0, $idx))
                : urldecode($pair);

            $value = ($idx !== false && strlen($pair) > $idx + 1)
                ? urldecode(substr($pair, $idx + 1))
                : '';

            if (isset($fragmentParams[$key])) {
                throw new InvalidDataException();
            }

            $fragmentParams[$key] = $value;
        }

        $appData = $this->validateAppData($fragmentParams['WebAppData'] ?? '', $maxAge, $validateData);
        $fragmentParams['_parsedWebAppData'] = $appData->getRawData();

        return new WebAppParams($fragmentParams, $appData);
    }

    /**
     * Проверяет соответствие хеша и значения vcfInfo.
     *
     * Позволяет проверить, что пользователь поделился номером телефона, привязанным к его профилю в МАКС.
     *
     * @param string $vcfInfo Исходное значение поля vcf_info.
     * @param string $hash Подпись из поля hash.
     * @throws EmptyDataException Если `vcfInfo` или `hash` пусты.
     * @throws InvalidHashException Если хеш не совпал с вычисленным.
     * @link https://dev.max.ru/docs-api/use-cases/sending-messages/keyboard/ Проверка контакта от `request_contact`.
     */
    public function validateContactAttachmentHash(string $vcfInfo, string $hash): void
    {
        if ($hash === '' || $vcfInfo === '') {
            throw new EmptyDataException();
        }

        $decodedVcf = str_replace(['\\r\\n', '\\n', '\\r'], ["\r\n", "\n", "\r"], $vcfInfo);
        $normalizedVcf = str_replace(["\r\n", "\r"], "\n", $decodedVcf);

        foreach (array_unique([$vcfInfo, $decodedVcf, $normalizedVcf]) as $candidate) {
            $signature = hash_hmac('sha256', $candidate, $this->accessToken->getValue(), true);

            if (self::matchesHash($signature, $hash)) {
                return;
            }
        }

        throw new InvalidHashException();
    }

    /**
     * Проверяет подпись номера телефона из MAX Bridge и её срок действия.
     *
     * @param string $phone Номер телефона из ответа `requestContact()`.
     * @param string $authDate Время создания подписи в миллисекундах из ответа `requestContact()`.
     * @param int $userId Идентификатор пользователя из проверенных данных запуска.
     * @param string $hash Подпись из ответа `requestContact()`.
     * @param positive-int $maxAge Допустимый возраст подписи в секундах. По умолчанию один час.
     * @throws DataExpiredException Если `authDate` имеет неверный формат или срок действия подписи истёк.
     * @throws InvalidHashException Если хеш не совпал с вычисленным.
     * @link https://dev.max.ru/docs/webapps/bridge/ Проверка номера телефона из `window.WebApp.requestContact()`.
     */
    public function validatePhoneNumber(
        string $phone,
        string $authDate,
        int $userId,
        string $hash,
        int $maxAge = 3600,
    ): void {
        $phone = str_starts_with($phone, '+') ? substr($phone, 1) : $phone;
        $data = "authDate={$authDate}\nphone={$phone}\nuserId={$userId}";

        $signature = hash_hmac('sha256', $data, $this->accessToken->getValue(), true);
        if (!self::matchesHash($signature, $hash)) {
            throw new InvalidHashException();
        }

        if (preg_match('/^\d{13}$/D', $authDate) !== 1 || time() - (int) substr($authDate, 0, -3) > $maxAge) {
            throw new DataExpiredException();
        }
    }

    /**
     * @link https://dev.max.ru/docs-api/use-cases/sending-messages/keyboard/ Сравнение подписи контакта.
     * @link https://dev.max.ru/docs/webapps/bridge/ Сравнение подписи номера телефона.
     */
    private static function matchesHash(string $signature, string $hash): bool
    {
        if (hash_equals(bin2hex($signature), strtolower($hash))) {
            return true;
        }

        $base64 = base64_encode($signature);
        $base64Url = strtr($base64, '+/', '-_');

        foreach ([$base64, rtrim($base64, '='), $base64Url, rtrim($base64Url, '=')] as $encoded) {
            if (hash_equals($encoded, $hash)) {
                return true;
            }
        }

        return false;
    }
}
