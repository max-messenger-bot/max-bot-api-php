<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\Request;

use DateTimeImmutable;
use MaxMessenger\Bot\MaxApiClient;
use MaxMessenger\Bot\Model\Enum\TextFormat;

use function array_values;
use function intdiv;
use function microtime;

/**
 * Новое тело отложенного сообщения.
 *
 * Объект используется при отправке нового отложенного сообщения в чат или канал
 * ({@see MaxApiClient::sendScheduledMessage()}) и редактировании сформированного отложенного
 * сообщения или поста ({@see MaxApiClient::editScheduledMessage()}).
 *
 * Параметры объекта содержат текст и способ его форматирования, вложения, ссылку на связанное сообщение
 * (ответ или пересылка), настройку PUSH-уведомлений для участников чата и запланированное время отправки.
 *
 * @link https://dev.max.ru/docs-api/objects/NewScheduledMessageBody
 */
final class NewScheduledMessageBody extends BaseRequestModel
{
    use ValidateRequiredTrait;
    use ValidateTrait;

    /**
     * @var array{
     *     text?: string,
     *     attachments?: list<AttachmentRequest>,
     *     link?: NewMessageLink,
     *     notify: bool,
     *     format?: TextFormat,
     *     scheduled_at: non-negative-int
     * }
     * @psalm-suppress NonInvariantDocblockPropertyType, InvalidPropertyAssignmentValue
     */
    protected array $data = [];

    /**
     * @param DateTimeImmutable|non-negative-int|null $scheduledAt Запланированное время отправки.
     *     Целое число задаёт Unix-время в миллисекундах. Сообщение можно отложить максимум на 365 дней.
     * @param string|null $text Текст сообщения (maxLength: 4000).
     * @param array<AttachmentRequest>|null $attachments Вложения сообщения. Если поле не передано или равно
     *     `null`, изменений не произойдёт. Если массив пуст, все вложения будут удалены.
     * @param NewMessageLink|null $link Ссылка на сообщение в чате или пост в канале.
     *     Ссылки на комментарии к постам в каналах не поддерживаются.
     * @param bool $notify Если `false`, участники чата не получат push-уведомления (по умолчанию `true`).
     *     Для каналов нужно передавать `true` или не указывать параметр: каналы не подразумевают
     *     отправку постов без push-уведомлений.
     * @param TextFormat|null $format Разметка текста сообщения. Подробнее —
     *     {@link https://dev.max.ru/docs-api/use-cases/sending-messages/text-formatting в разделе «Форматирование»}.
     */
    public function __construct(
        DateTimeImmutable|int|null $scheduledAt = null,
        ?string $text = null,
        ?array $attachments = null,
        ?NewMessageLink $link = null,
        bool $notify = true,
        ?TextFormat $format = null,
    ) {
        $this->required = ['scheduled_at'];

        if ($scheduledAt !== null) {
            $this->setScheduledAt($scheduledAt);
        }
        if ($text !== null) {
            $this->setText($text);
        }
        if ($attachments !== null) {
            $this->setAttachments($attachments);
        }
        if ($link !== null) {
            $this->setLink($link);
        }
        $this->setNotify($notify);
        if ($format !== null) {
            $this->setFormat($format);
        }
    }

    /**
     * @return list<AttachmentRequest>|null
     */
    public function getAttachments(): ?array
    {
        return $this->data['attachments'] ?? null;
    }

    public function getFormat(): ?TextFormat
    {
        return $this->data['format'] ?? null;
    }

    public function getLink(): ?NewMessageLink
    {
        return $this->data['link'] ?? null;
    }

    public function getNotify(): bool
    {
        return $this->data['notify'];
    }

    public function getScheduledAt(): DateTimeImmutable
    {
        return self::makeDateTime($this->data['scheduled_at']);
    }

    /**
     * @return non-negative-int
     */
    public function getScheduledAtRaw(): int
    {
        return $this->data['scheduled_at'];
    }

    public function getText(): ?string
    {
        return $this->data['text'] ?? null;
    }

    public function issetAttachments(): bool
    {
        return isset($this->data['attachments']);
    }

    public function issetFormat(): bool
    {
        return isset($this->data['format']);
    }

    public function issetLink(): bool
    {
        return isset($this->data['link']);
    }

    public function issetScheduledAt(): bool
    {
        return isset($this->data['scheduled_at']);
    }

    public function issetText(): bool
    {
        return isset($this->data['text']);
    }

    /**
     * Создаёт тело запроса с заданным временем отправки.
     *
     * @param DateTimeImmutable|non-negative-int $scheduledAt Запланированное время отправки.
     *     Целое число задаёт Unix-время в миллисекундах. Сообщение можно отложить максимум на 365 дней.
     * @param string|null $text Текст сообщения (maxLength: 4000).
     * @param array<AttachmentRequest>|null $attachments Вложения сообщения. Если поле не передано или равно
     *     `null`, изменений не произойдёт. Если массив пуст, все вложения будут удалены.
     * @param NewMessageLink|null $link Ссылка на сообщение в чате или пост в канале.
     *     Ссылки на комментарии к постам в каналах не поддерживаются.
     * @param bool $notify Если `false`, участники чата не получат push-уведомления (по умолчанию `true`).
     *     Для каналов нужно передавать `true` или не указывать параметр: каналы не подразумевают
     *     отправку постов без push-уведомлений.
     * @param TextFormat|null $format Разметка текста сообщения. Подробнее —
     *     {@link https://dev.max.ru/docs-api/use-cases/sending-messages/text-formatting в разделе «Форматирование»}.
     */
    public static function make(
        DateTimeImmutable|int $scheduledAt,
        ?string $text = null,
        ?array $attachments = null,
        ?NewMessageLink $link = null,
        bool $notify = true,
        ?TextFormat $format = null,
    ): self {
        return new self($scheduledAt, $text, $attachments, $link, $notify, $format);
    }

    /**
     * Создаёт тело запроса на отправку отложенного сообщения.
     *
     * @param DateTimeImmutable|non-negative-int|null $scheduledAt Запланированное время отправки.
     *     Целое число задаёт Unix-время в миллисекундах. Сообщение можно отложить максимум на 365 дней.
     * @param string|null $text Текст сообщения (maxLength: 4000).
     * @param array<AttachmentRequest>|null $attachments Вложения сообщения. Если поле не передано или равно
     *     `null`, изменений не произойдёт. Если массив пуст, все вложения будут удалены.
     * @param NewMessageLink|null $link Ссылка на сообщение в чате или пост в канале.
     *     Ссылки на комментарии к постам в каналах не поддерживаются.
     * @param bool $notify Если `false`, участники чата не получат push-уведомления (по умолчанию `true`).
     *     Для каналов нужно передавать `true` или не указывать параметр: каналы не подразумевают
     *     отправку постов без push-уведомлений.
     * @param TextFormat|null $format Разметка текста сообщения. Подробнее —
     *     {@link https://dev.max.ru/docs-api/use-cases/sending-messages/text-formatting в разделе «Форматирование»}.
     */
    public static function new(
        DateTimeImmutable|int|null $scheduledAt = null,
        ?string $text = null,
        ?array $attachments = null,
        ?NewMessageLink $link = null,
        bool $notify = true,
        ?TextFormat $format = null,
    ): self {
        return new self($scheduledAt, $text, $attachments, $link, $notify, $format);
    }

    /**
     * @param array<AttachmentRequest> $attachments Вложения сообщения. Если массив пуст, все вложения будут удалены.
     * @return $this
     */
    public function setAttachments(array $attachments): self
    {
        $this->data['attachments'] = array_values($attachments);

        return $this;
    }

    /**
     * @param TextFormat $format Разметка текста сообщения. Подробнее —
     *     {@link https://dev.max.ru/docs-api/use-cases/sending-messages/text-formatting в разделе «Форматирование»}.
     * @return $this
     */
    public function setFormat(TextFormat $format): self
    {
        $this->data['format'] = $format;

        return $this;
    }

    /**
     * @param NewMessageLink $link Ссылка на сообщение в чате или пост в канале.
     *     Ссылки на комментарии к постам в каналах не поддерживаются.
     * @return $this
     */
    public function setLink(NewMessageLink $link): self
    {
        $this->data['link'] = $link;

        return $this;
    }

    /**
     * @param bool $notify Если `false`, участники чата не получат push-уведомления (по умолчанию `true`).
     *     Для каналов нужно передавать `true` или не указывать параметр: каналы не подразумевают
     *     отправку постов без push-уведомлений.
     * @return $this
     */
    public function setNotify(bool $notify): self
    {
        $this->data['notify'] = $notify;

        return $this;
    }

    /**
     * @param DateTimeImmutable|non-negative-int $scheduledAt Запланированное время отправки.
     *     Целое число задаёт Unix-время в миллисекундах. Сообщение можно отложить максимум на 365 дней.
     * @return $this
     */
    public function setScheduledAt(DateTimeImmutable|int $scheduledAt): self
    {
        if ($scheduledAt instanceof DateTimeImmutable) {
            $scheduledAt = (int) $scheduledAt->format('Uv');
        }

        $now = (int) (microtime(true) * 1000.0);
        $minimum = (intdiv($now, 60000) + 1) * 60000;
        $maximum = $now + 365 * 86400 * 1000;
        self::validateInt('scheduledAt', $scheduledAt, $minimum, $maximum);

        /** @var non-negative-int $scheduledAt */
        $this->data['scheduled_at'] = $scheduledAt;

        return $this;
    }

    /**
     * @param string $text Текст сообщения (maxLength: 4000).
     * @return $this
     */
    public function setText(string $text): self
    {
        self::validateString('text', $text, maxLength: 4000);

        $this->data['text'] = $text;

        return $this;
    }

    /**
     * @return $this
     */
    public function unsetAttachments(): self
    {
        unset($this->data['attachments']);

        return $this;
    }

    /**
     * @return $this
     */
    public function unsetFormat(): self
    {
        unset($this->data['format']);

        return $this;
    }

    /**
     * @return $this
     */
    public function unsetLink(): self
    {
        unset($this->data['link']);

        return $this;
    }

    /**
     * @return $this
     */
    public function unsetText(): self
    {
        unset($this->data['text']);

        return $this;
    }
}
