<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Tests\Manual\Support;

use MaxMessenger\Bot\Model\Enum\ChatType;
use MaxMessenger\Bot\Model\Response\Chat;

use function array_intersect;
use function array_is_list;
use function array_key_exists;
use function array_keys;
use function get_debug_type;
use function is_array;
use function is_int;
use function is_string;
use function sprintf;

/**
 * Проверяет поля raw-ответа getChat для ручных сценариев.
 */
final class ChatResponseCheck
{
    /**
     * Сверяет тип, обязательные и допустимые поля чата, а также структуру настроек реакций.
     */
    public static function check(Chat $chat, ChatType $expectedType): bool
    {
        $data = $chat->getRawData();
        $name = match ($expectedType) {
            ChatType::Channel => 'Информация о канале',
            ChatType::Chat => 'Информация о групповом чате',
            ChatType::Dialog => 'Информация о диалоге',
        };
        $required = ['chat_id', 'type', 'status', 'last_event_time', 'participants_count', 'is_public'];
        $optional = ['chat_message_id'];
        if ($expectedType === ChatType::Dialog) {
            $required[] = 'dialog_with_user';
        } else {
            $required = [...$required, 'title', 'messages_count', 'reactions_settings'];
            $optional = [...$optional, 'description', 'icon', 'owner_id', 'participants', 'pinned_message'];
            if (($data['is_public'] ?? null) === true) {
                $required[] = 'link';
            } else {
                $optional[] = 'link';
            }
        }

        $actualFields = array_keys($data);
        $expectedFields = [...$required, ...array_intersect($optional, $actualFields)];
        $fieldsMatch = Console::compareArrays($expectedFields, $actualFields, sort: true);
        if (!$fieldsMatch) {
            ManualTestReport::fail($name, 'Список полей не совпал с ожидаемым.');
        }
        $typeMatches = ($data['type'] ?? null) === $expectedType->value;
        if (!$typeMatches) {
            ManualTestReport::fail($name, sprintf('Ожидался тип %s.', $expectedType->value));
        }

        if ($expectedType === ChatType::Dialog) {
            $user = $data['dialog_with_user'] ?? null;
            if (!is_array($user) || array_key_exists('reactions_settings', $user)) {
                ManualTestReport::fail($name, 'Ожидался объект dialog_with_user без поля reactions_settings.');

                return false;
            }

            return $fieldsMatch && $typeMatches;
        }

        $reactionsMatch = self::checkReactions($name . ' / reactions_settings', $data['reactions_settings'] ?? null);

        return $fieldsMatch && $typeMatches && $reactionsMatch;
    }

    /**
     * @param non-empty-string $name
     */
    private static function checkReactions(string $name, mixed $settings): bool
    {
        if (!is_array($settings)) {
            ManualTestReport::fail($name, 'Настройки реакций должны быть объектом.');

            return false;
        }

        $expectedTypes = [
            'is_active' => 'bool',
            'update_time' => 'int',
            'max_unique_reactions' => 'int',
            'included' => 'bool',
            'reactions' => 'array',
        ];
        $valid = Console::compareArrays(array_keys($expectedTypes), array_keys($settings), sort: true);
        if (!$valid) {
            ManualTestReport::fail($name, 'Список полей настроек реакций не совпал с ожидаемым.');
        }
        foreach ($expectedTypes as $field => $expectedType) {
            if (!array_key_exists($field, $settings)) {
                continue;
            }
            $actualType = get_debug_type($settings[$field]);
            if ($actualType !== $expectedType) {
                ManualTestReport::fail($name, sprintf(
                    'Поле %s должно иметь тип %s, получен %s.',
                    $field,
                    $expectedType,
                    $actualType,
                ));
                $valid = false;
            }
        }

        /** @var mixed $maxUniqueReactions */
        $maxUniqueReactions = $settings['max_unique_reactions'] ?? null;
        if (is_int($maxUniqueReactions) && ($maxUniqueReactions < 1 || $maxUniqueReactions > 8)) {
            ManualTestReport::fail($name, sprintf(
                'Поле max_unique_reactions должно быть от 1 до 8, получено %d.',
                $maxUniqueReactions,
            ));
            $valid = false;
        }

        /** @var mixed $reactions */
        $reactions = $settings['reactions'] ?? null;
        if (is_array($reactions)) {
            if (!array_is_list($reactions)) {
                ManualTestReport::fail($name, 'Поле reactions должно быть списком.');
                $valid = false;
            }
            /** @var mixed $reaction */
            foreach ($reactions as $index => $reaction) {
                if (!is_string($reaction)) {
                    ManualTestReport::fail($name, sprintf(
                        'Элемент reactions[%s] должен иметь тип string, получен %s.',
                        $index,
                        get_debug_type($reaction),
                    ));
                    $valid = false;
                }
            }
        }
        if ($valid) {
            Console::success(sprintf('%s: список полей и типы проверены.', $name));
        }

        return $valid;
    }
}
