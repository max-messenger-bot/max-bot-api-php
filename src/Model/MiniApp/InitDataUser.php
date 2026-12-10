<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\MiniApp;

use function is_int;
use function is_string;

/**
 * Пользователь, открывший мини-приложение MAX.
 *
 * @link https://dev.max.ru/docs/webapps/validation/
 * @link https://dev.max.ru/docs/webapps/bridge/
 */
final class InitDataUser extends BaseMiniAppModel
{
    /**
     * @var array{
     *     id: int,
     *     first_name: non-empty-string,
     *     last_name?: string|null,
     *     username?: string|null,
     *     language_code?: string|null,
     *     photo_url?: string|null
     * }
     * @psalm-suppress PropertyNotSetInConstructor, NonInvariantDocblockPropertyType
     */
    protected readonly array $data;

    /**
     * @return non-empty-string Имя пользователя.
     */
    public function getFirstName(): string
    {
        return $this->data['first_name'];
    }

    /**
     * @return int Идентификатор пользователя.
     */
    public function getId(): int
    {
        return $this->data['id'];
    }

    /**
     * @return string|null Язык интерфейса MAX, если он передан.
     */
    public function getLanguageCode(): ?string
    {
        return $this->data['language_code'] ?? null;
    }

    /**
     * @return string Фамилия пользователя или пустая строка, если она не указана.
     */
    public function getLastName(): string
    {
        return $this->data['last_name'] ?? '';
    }

    /**
     * @return non-empty-string|null Адрес фотографии профиля.
     */
    public function getPhotoUrl(): ?string
    {
        return ($result = $this->data['photo_url'] ?? null) !== null && $result !== '' ? $result : null;
    }

    /**
     * @return non-empty-string|null Никнейм пользователя.
     */
    public function getUsername(): ?string
    {
        return ($result = $this->data['username'] ?? null) !== null && $result !== '' ? $result : null;
    }

    /**
     * Проверяет обязательные поля и типы данных пользователя.
     *
     * @psalm-suppress DocblockTypeContradiction Метод валидации данных.
     */
    public function isValid(): bool
    {
        if (
            !is_int($this->data['id'] ?? null)
            || !is_string($this->data['first_name'] ?? null)
            || $this->data['first_name'] === ''
        ) {
            return false;
        }

        foreach (['last_name', 'username', 'language_code', 'photo_url'] as $field) {
            if (isset($this->data[$field]) && !is_string($this->data[$field])) {
                return false;
            }
        }

        return true;
    }
}
