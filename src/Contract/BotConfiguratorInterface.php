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
     * Чтобы зарегистрировать методы конфигуратора по атрибутам, вам нужно вызвать
     * `$bot->registerHandlersByAttributes($this)`.
     *
     * @param MaxBot $bot Настраиваемый бот.
     */
    public function configure(MaxBot $bot): void;
}
