<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\HttpClient\Exception\HttpResponse\Http;

/**
 * Ошибка доступа (HTTP 403).
 *
 * У бота нет доступа к ресурсу. Для чатов и каналов возможные причины:
 * - Пользователь приостановил бота, удалил чат или канал с ботом.
 * - Бот не является администратором чата или канала либо у него недостаточно прав.
 */
final class ForbiddenException extends HttpException {}
