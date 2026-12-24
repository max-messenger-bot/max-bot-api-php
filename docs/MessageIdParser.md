# MessageIdParser

`MaxMessenger\Bot\Support\MessageIdParser` разбирает два формата идентификаторов МАКС.

Для разбора поддерживаемого формата требуется 64-битная сборка PHP.

## Разбор mid

Идентификатор сообщения доступен через `$message->getBody()->getMid()`. Парсер принимает префикс `mid.` и ровно
32 шестнадцатеричных символа. В шестнадцатеричной части допустимы оба регистра.

```php
use MaxMessenger\Bot\Support\MessageIdParser;

$parsed = MessageIdParser::tryParse($message->getBody()->getMid());
if ($parsed !== null) {
    $chatId = $parsed->chatId;
    $timestamp = $parsed->timestamp;
}
```

### Свойства `ParsedMid`

| Свойство    | Значение                                           |
|-------------|----------------------------------------------------|
| `mid`       | Исходная строка идентификатора                     |
| `chatId`    | Идентификатор чата                                 |
| `seq`       | Идентификатор сообщения внутри чата                |
| `timestamp` | Unix-время в миллисекундах из старших 48 бит `seq` |
| `seqLow16`  | Младшие 16 бит `seq` как число от 0 до 65535       |

## Разбор chat_message_id

`Chat::getChatMessageId()` возвращает идентификатор сообщения с кнопкой, через которую был инициирован чат,
или `null`, если МАКС не передал это поле. Парсер принимает 35 символов в формате Base64URL без знаков заполнения.

```php
use MaxMessenger\Bot\Support\MessageIdParser;

$chatMessageId = $chat->getChatMessageId();
if ($chatMessageId !== null) {
    $parsed = MessageIdParser::tryParseChatMessageId($chatMessageId);
    if ($parsed !== null) {
        $originMessageId = $parsed->parsedMid->mid;
        $senderId = $parsed->userId;
    }
}
```

### Свойства `ParsedChatMessageId`

| Свойство           | Значение                                                     |
|--------------------|--------------------------------------------------------------|
| `chatMessageId`    | Исходное значение `chat_message_id`                          |
| `parsedMid`        | Объект `ParsedMid` с восстановленным `mid` в нижнем регистре |
| `userId`           | Идентификатор отправителя сообщения с кнопкой                |
| `byte0` и `byte17` | Байты по индексам 0 и 17, назначение которых не определено   |

## Обработка ошибок

Если формат строки не поддерживается:

- `tryParse()` и `tryParseChatMessageId()` возвращают `null`.
- `parse()` и `parseChatMessageId()` выбрасывают `InvalidArgumentException`.

Все четыре метода выбрасывают `RuntimeException`, если строка соответствует формату,
но PHP собран без поддержки 64-битных целых чисел.
