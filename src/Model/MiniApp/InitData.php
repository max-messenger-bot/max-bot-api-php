<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\MiniApp;

use Throwable;

use function array_key_exists;
use function is_string;
use function json_decode;

/**
 * Данные запуска мини-приложения MAX из параметров `initData`.
 *
 * @link https://dev.max.ru/docs/webapps/validation/
 * @link https://dev.max.ru/docs/webapps/bridge/
 */
final class InitData extends BaseMiniAppModel
{
    /**
     * @var array{
     *     auth_date: string,
     *     chat?: string,
     *     hash: string,
     *     ip?: string,
     *     query_id?: string,
     *     start_param?: string,
     *     user: string
     * }
     * @psalm-suppress PropertyNotSetInConstructor, NonInvariantDocblockPropertyType
     */
    protected readonly array $data;
    private InitDataChat|false|null $chat = false;
    private InitDataUser|false $user = false;

    /**
     * @return int Время выдачи данных в секундах Unix.
     */
    public function getAuthDate(): int
    {
        return (int) $this->data['auth_date'];
    }

    /**
     * @return InitDataChat|null Чат, из которого открыто мини-приложение, если он передан.
     */
    public function getChat(): ?InitDataChat
    {
        return $this->chat === false
            ? ($this->chat = isset($this->data['chat']) ? new InitDataChat(self::decode($this->data['chat'])) : null)
            : $this->chat;
    }

    /**
     * @return string Подпись параметров запуска в шестнадцатеричном виде.
     */
    public function getHash(): string
    {
        return $this->data['hash'];
    }

    /**
     * @return string|null IP-адрес пользователя.
     */
    public function getIp(): ?string
    {
        return $this->data['ip'] ?? null;
    }

    /**
     * @return string Идентификатор сессии запуска мини-приложения или пустая строка, если он не задан.
     */
    public function getQueryId(): string
    {
        return $this->data['query_id'] ?? '';
    }

    /**
     * @return string Параметр запуска мини-приложения или пустая строка, если он отсутствует.
     */
    public function getStartParam(): string
    {
        return $this->data['start_param'] ?? '';
    }

    /**
     * @return InitDataUser Пользователь, открывший мини-приложение.
     */
    public function getUser(): InitDataUser
    {
        return $this->user === false
            ? $this->user = new InitDataUser(self::decode($this->data['user']))
            : $this->user;
    }

    /**
     * Проверяет обязательные поля и типы данных запуска, пользователя и переданного чата.
     *
     * @psalm-suppress DocblockTypeContradiction Метод валидации данных.
     */
    public function isValid(): bool
    {
        if (
            !is_string($this->data['auth_date'] ?? null)
            || !is_string($this->data['hash'] ?? null)
            || !is_string($this->data['user'] ?? null)
        ) {
            return false;
        }

        foreach (['chat', 'ip', 'query_id', 'start_param'] as $field) {
            if (array_key_exists($field, $this->data) && !is_string($this->data[$field])) {
                return false;
            }
        }

        try {
            return $this->getUser()->isValid() && ($this->getChat()?->isValid() ?? true);
        } catch (Throwable) {
            return false;
        }
    }

    private static function decode(string $json): array
    {
        /** @var array */
        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }
}
