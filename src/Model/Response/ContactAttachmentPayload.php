<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\Response;

use MaxMessenger\Bot\Support\MaxSignValidator;

use function preg_match_all;
use function str_replace;

/**
 * Данные прикреплённого к сообщению контакта.
 *
 * @link https://dev.max.ru/docs-api/objects/Message/
 */
class ContactAttachmentPayload extends BaseResponseModel
{
    /**
     * @var array{
     *     vcf_info?: non-empty-string,
     *     hash?: non-empty-string,
     *     max_info?: array
     * }
     * @psalm-suppress PropertyNotSetInConstructor, NonInvariantDocblockPropertyType
     */
    protected readonly array $data;
    private User|false|null $maxInfo = false;

    /**
     * @return non-empty-string|null Хеш информации о пользователе в формате VCF. Используется для проверки того,
     *     что пользователь поделился номером телефона, привязанным к его профилю в МАКС.
     * @see MaxSignValidator::validateContactAttachmentHash()
     */
    public function getHash(): ?string
    {
        return $this->data['hash'] ?? null;
    }

    /**
     * @return User|null Информация о пользователе.
     */
    public function getMaxInfo(): ?User
    {
        return $this->maxInfo === false
            ? ($this->maxInfo = User::newFromNullableData($this->data['max_info'] ?? null))
            : $this->maxInfo;
    }

    /**
     * Извлекает номера телефонов из полей `TEL` в порядке их записи в VCF.
     *
     * По умолчанию метод берёт часть номера до первой точки с запятой и удаляет пробелы, скобки, точки и дефисы.
     * Начальный плюс сохраняется. В полном режиме метод сохраняет форматирование, символы набора и добавочные части.
     * Например, для `tel:+1-202-555-0100;ext=123` он вернёт `+12025550100` или `+1-202-555-0100;ext=123`
     * соответственно. Записи без цифр до первой точки с запятой пропускаются.
     *
     * @param bool $full Вернуть номера в полном виде.
     * @return non-empty-list<non-empty-string>|null Номера телефонов или `null`, если их нет.
     */
    public function getPhones(bool $full = false): ?array
    {
        $vcfInfo = str_replace(["\r\n", "\r"], "\n", $this->getVcfInfo() ?? '');
        $vcfInfo = str_replace(["\n ", "\n\t"], '', $vcfInfo);
        $valuePattern = $full
            ? '(?: *tel:)?+((?=[^;\n]*\d)[^\n]+)'
            : ' *+(?:tel:)?(\+?[ ().-]*\d[\d ().-]*)(?:;[^\n]*)?';
        $pattern = '/^(?:[\w-]+\.)?TEL(?:;(?:[^":\n]++|"[^"\n]*")*+)?:' . $valuePattern . '$/mi';

        if (preg_match_all($pattern, $vcfInfo, $matches) > 0) {
            /** @var non-empty-list<non-empty-string> */
            return $full ? $matches[1] : str_replace([' ', '(', ')', '.', '-'], '', $matches[1]);
        }

        return null;
    }

    /**
     * @return non-empty-string|null Информация о пользователе в формате VCF.
     */
    public function getVcfInfo(): ?string
    {
        return $this->data['vcf_info'] ?? null;
    }
}
