<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\Response;

use DateTimeImmutable;

/**
 * Настройки реакций в чате или канале.
 */
class ReactionsSettings extends BaseResponseModel
{
    /**
     * @var array{
     *     is_active: bool,
     *     update_time: non-negative-int,
     *     max_unique_reactions: int<1, 8>,
     *     included: bool,
     *     reactions: list<non-empty-string>
     * }
     * @psalm-suppress PropertyNotSetInConstructor, NonInvariantDocblockPropertyType
     */
    protected readonly array $data;

    /**
     * @return int<1, 8> Максимальное количество разных реакций на сообщение или пост.
     */
    public function getMaxUniqueReactions(): int
    {
        return $this->data['max_unique_reactions'];
    }

    /**
     * @return list<non-empty-string> Список разрешённых реакций.
     */
    public function getReactions(): array
    {
        return $this->data['reactions'];
    }

    /**
     * @return DateTimeImmutable|null Время последнего обновления настроек реакций.
     */
    public function getUpdateTime(): ?DateTimeImmutable
    {
        $updateTime = $this->data['update_time'];

        return $updateTime === 0 ? null : static::makeDateTime($updateTime);
    }

    /**
     * @return non-negative-int Время последнего обновления настроек реакций (Unix-время в миллисекундах).
     */
    public function getUpdateTimeRaw(): int
    {
        return $this->data['update_time'];
    }

    /**
     * @return bool Включены ли реакции в чате или канале.
     */
    public function isActive(): bool
    {
        return $this->data['is_active'];
    }

    /**
     * @return bool Используется ли список разрешённых реакций.
     */
    public function isIncluded(): bool
    {
        return $this->data['included'];
    }
}
