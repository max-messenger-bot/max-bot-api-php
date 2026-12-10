<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\MiniApp;

use ArrayIterator;
use MaxMessenger\Bot\Contract\ModelInterface;
use MaxMessenger\Bot\Exception\ActionProhibited;
use Traversable;

/**
 * Базовая модель данных мини-приложения МАКС.
 */
abstract class BaseMiniAppModel implements ModelInterface
{
    public function __construct(
        protected readonly array $data,
    ) {}

    /**
     * Возвращает исходные данные модели для сериализации.
     */
    final public function __serialize(): array
    {
        return $this->data;
    }

    /**
     * Восстанавливает исходные данные модели при десериализации.
     *
     * @param array $data Сериализованные данные модели.
     */
    final public function __unserialize(array $data): void
    {
        $this->data = $data;
    }

    /**
     * @return Traversable<array-key, mixed> Итератор по исходным данным модели.
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->data);
    }

    /**
     * @return array Исходные данные модели.
     */
    final public function getRawData(): array
    {
        return $this->data;
    }

    /**
     * Возвращает исходные данные модели для сериализации в JSON.
     */
    final public function jsonSerialize(): array
    {
        return $this->getRawData();
    }

    /**
     * Проверяет наличие поля в исходных данных модели.
     *
     * @param array-key $offset Имя или индекс поля.
     */
    public function offsetExists(mixed $offset): bool
    {
        return isset($this->data[$offset]);
    }

    /**
     * @param array-key $offset Имя или индекс поля.
     * @return mixed Значение поля или `null`, если его нет.
     */
    public function offsetGet(mixed $offset): mixed
    {
        return $this->data[$offset] ?? null;
    }

    /**
     * Отклоняет попытку изменить исходные данные модели.
     *
     * @param array-key|null $offset Имя или индекс поля.
     * @param mixed $value Новое значение поля.
     * @internal
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new ActionProhibited();
    }

    /**
     * Отклоняет попытку удалить поле из исходных данных модели.
     *
     * @param array-key $offset Имя или индекс поля.
     * @internal
     */
    final public function offsetUnset(mixed $offset): void
    {
        throw new ActionProhibited();
    }
}
