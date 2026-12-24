<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\MiniApp;

use MaxMessenger\Bot\Model\Enum\ChatType;

use function is_int;
use function is_string;
use function strtolower;

/**
 * Чат, из которого открыто мини-приложение МАКС.
 *
 * @link https://dev.max.ru/docs/webapps/validation/
 * @link https://dev.max.ru/docs/webapps/bridge/
 */
final class InitDataChat extends BaseMiniAppModel
{
    /**
     * @var array{
     *     id: int,
     *     type: string
     * }
     * @psalm-suppress PropertyNotSetInConstructor, NonInvariantDocblockPropertyType
     */
    protected readonly array $data;

    /**
     * @return int Идентификатор чата.
     */
    public function getId(): int
    {
        return $this->data['id'];
    }

    /**
     * @return ChatType|null Известный SDK тип чата.
     */
    public function getType(): ?ChatType
    {
        return ChatType::tryFrom(strtolower($this->data['type']));
    }

    /**
     * @return string Тип чата в формате МАКС (`DIALOG`, `CHAT` или `CHANNEL`).
     */
    public function getTypeRaw(): string
    {
        return $this->data['type'];
    }

    /**
     * Проверяет типы обязательных полей чата.
     */
    public function isValid(): bool
    {
        return is_int($this->data['id'] ?? null) && is_string($this->data['type'] ?? null);
    }
}
