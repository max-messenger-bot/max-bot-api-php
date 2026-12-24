<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Contract;

use MaxMessenger\Bot\MaxBot;

/**
 * Конфигуратор бота, вызываемый при регистрации объекта с обработчиками.
 */
interface BotConfiguratorInterface
{
    /**
     * Настраивает бота при вызове {@see MaxBot::registerHandlers()}.
     *
     * Методы конфигуратора можно зарегистрировать по атрибутам через `$bot->registerHandlersByAttributes($this)`.
     *
     * @param MaxBot $bot Настраиваемый бот.
     */
    public function configure(MaxBot $bot): void;
}
