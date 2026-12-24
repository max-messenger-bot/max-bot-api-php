<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\Response;

/**
 * Отправленное сообщение в чате или опубликованный пост в канале.
 *
 * Содержит общую информацию о сообщении в чате или посте в канале: данные об отправителе и получателе,
 * время создания сообщения, содержимое (текст и вложения), контекст связи с другими сообщениями
 * (ответ или пересылка), а также публичную ссылку на пост в канале.
 *
 * Возвращается в обновлении {@see MessageCreatedUpdate}.
 *
 * @link https://dev.max.ru/docs-api/objects/Update/
 */
class CreatedMessage extends Message
{
    /**
     * @var array{
     *     scheduled_mid?: string
     * }
     * @psalm-suppress PropertyNotSetInConstructor, NonInvariantDocblockPropertyType
     */
    protected readonly array $data;

    /**
     * @return string|null Идентификатор отложенного сообщения или поста.
     *     Возвращается при фактической отправке отложенного сообщения или поста.
     */
    public function getScheduledMid(): ?string
    {
        return $this->data['scheduled_mid'] ?? null;
    }
}
