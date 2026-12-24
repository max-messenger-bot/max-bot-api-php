<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Tests\Manual\Support;

use DateTimeImmutable;
use MaxMessenger\Bot\Model\Request\NewScheduledMessageBody;
use MaxMessenger\Bot\Model\Response\ScheduledMessage;
use Throwable;

use function array_map;

/**
 * Проверяет жизненный цикл отложенного сообщения в ручном сценарии.
 */
final class ScheduledMessageCheck
{
    /**
     * Очищает список отложенных сообщений и проверяет создание, изменение и удаление сообщения.
     *
     * @param int $chatId Идентификатор тестового диалога, чата или канала.
     * @param callable(NewScheduledMessageBody): ScheduledMessage $send Отправляет отложенное сообщение.
     */
    public static function run(int $chatId, callable $send): void
    {
        Console::console()->section('Проверка отложенных сообщений');
        $client = Max::apiClient();
        $getMessages = static fn(): array => $client->getScheduledMessages(chatId: $chatId, count: 100)->getMessages();

        try {
            // Повторно запрашиваем первую страницу, пока не удалены все сообщения.
            while (($messages = $getMessages()) !== []) {
                foreach ($messages as $message) {
                    $client->deleteScheduledMessage($message);
                    Console::writeln(
                        'Перед тестом удалено отложенное сообщение. Дата отправки: %s. Текст: %s',
                        $message->getScheduledAt()->format('Y-m-d H:i:s.v P'),
                        $message->getText(),
                    );
                }
            }

            $runId = ManualEnvironment::getTestRunId();
            $text = 'Отложенное сообщение SDK ' . $runId;
            $body = new NewScheduledMessageBody(new DateTimeImmutable('+1 day'), $text);
            $created = $send($body);
            $mid = $created->getBody()->getMid();
            $expected = ['mid' => $mid, 'text' => $text, 'scheduled_at' => $body->getScheduledAtRaw()];
            self::check('Список после создания', [$expected], array_map(self::messageData(...), $getMessages()));

            $editedText = 'Изменённое отложенное сообщение SDK ' . $runId;
            $body->setText($editedText);
            $edited = $client->editScheduledMessage($mid, $body);
            $expected['text'] = $editedText;
            self::check('Изменение текста с сохранением mid и времени', $expected, self::messageData($edited));

            $body->setScheduledAt(new DateTimeImmutable('+2 days'));
            $rescheduled = $client->editScheduledMessage($edited, $body);
            $newMid = $rescheduled->getBody()->getMid();
            $expected['mid'] = $newMid;
            $expected['scheduled_at'] = $body->getScheduledAtRaw();
            self::check('Изменение времени отложенного сообщения', $expected, self::messageData($rescheduled));
            $midChanged = $newMid !== $edited->getBody()->getMid();
            self::check('Смена mid при переносе', ['mid изменился' => true], ['mid изменился' => $midChanged]);
            self::check('Список после переноса', [$expected], array_map(self::messageData(...), $getMessages()));

            $client->deleteScheduledMessage($newMid);
            self::check('Пустой список после удаления', [], array_map(self::messageData(...), $getMessages()));
        } catch (Throwable $exception) {
            ManualTestReport::fail('Жизненный цикл отложенного сообщения', $exception);
        }
    }

    /**
     * @param non-empty-string $name
     */
    private static function check(string $name, array $expected, array $actual): void
    {
        if (Console::compareArrays($expected, $actual)) {
            Console::success($name);
        } else {
            ManualTestReport::fail($name, 'Ответ API не совпал с ожидаемым.');
        }
    }

    /**
     * @return array{mid: non-empty-string, text: string, scheduled_at: non-negative-int}
     */
    private static function messageData(ScheduledMessage $message): array
    {
        return [
            'mid' => $message->getBody()->getMid(),
            'text' => $message->getText(),
            'scheduled_at' => $message->getScheduledAtRaw(),
        ];
    }
}
