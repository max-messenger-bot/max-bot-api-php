# Отправка сообщений

Документация описывает способы отправки сообщений через Max Messenger Bot API.

## Содержание

- [Основные методы](#основные-методы)
    - [sendMessageToChat](#sendmessagetochat)
    - [sendMessageToUser](#sendmessagetouser)
    - [sendMessage](#sendmessage)
    - [sendScheduledMessageToChat](#sendscheduledmessagetochat)
    - [sendScheduledMessageToUser](#sendscheduledmessagetouser)
    - [sendScheduledMessage](#sendscheduledmessage)
- [Создание сообщения](#создание-сообщения)
    - [Простое текстовое сообщение](#простое-текстовое-сообщение)
    - [Через NewMessageBody](#через-newmessagebody)
    - [Особенности отложенных сообщений](#особенности-отложенных-сообщений)
- [Форматирование текста](#форматирование-текста)
    - [Цитаты в форматированном тексте](#цитаты-в-форматированном-тексте)
- [Ссылки в сообщениях](#ссылки-в-сообщениях)
    - [Ответ на сообщение](#ответ-на-сообщение)
    - [Пересылка сообщения](#пересылка-сообщения)
- [Вложения](#вложения)
    - [Изображения](#изображения)
    - [Видео](#видео)
    - [Аудио](#аудио)
    - [Файлы](#файлы)
    - [Стикеры](#стикеры)
    - [Геолокация](#геолокация)
    - [Контакт](#контакт)
    - [Предпросмотр ссылки](#предпросмотр-ссылки)
- [Клавиатуры](#клавиатуры)
    - [Inline-клавиатура](#inline-клавиатура)
    - [Типы кнопок](#типы-кнопок)
- [Отправка из обработчиков событий](#отправка-из-обработчиков-событий)
    - [Методы reply](#методы-reply)
    - [Методы sendMessageToChat / sendMessageToUser](#методы-sendmessagetochat--sendmessagetouser)
    - [Методы forwardToChat / forwardToUser](#методы-forwardtochat--forwardtouser)
- [Уведомления и оповещения](#уведомления-и-оповещения)
    - [Без уведомления](#без-уведомления)
    - [Действия бота](#действия-бота)
- [Ограничения частоты](#ограничения-частоты)
- [Обработка ошибок](#обработка-ошибок)
- [Ответ метода](#ответ-метода)
- [Редактирование сообщений](#редактирование-сообщений)
- [Удаление сообщений](#удаление-сообщений)
- [Комментарии к постам в канале](#комментарии-к-постам-в-канале)

## Основные методы

### sendMessageToChat

Отправляет сообщение в чат по его ID:

```php
use MaxMessenger\Bot\MaxApiClient;

$client = new MaxApiClient('your-access-token', useRussianTrustedCaCertificates: true);

$result = $client->sendMessageToChat($chatId, 'Привет, чат!');
```

Параметры:

- `$chatId` (int) — ID чата
- `$messageBody` (NewMessageBody|RawModel|string) — тело сообщения
- `$disableLinkPreview` (bool) — отключение предпросмотра ссылок (по умолчанию `false`)

### sendMessageToUser

Отправляет сообщение пользователю по его ID:

```php
$result = $client->sendMessageToUser($userId, 'Привет!');
```

Параметры:

- `$userId` (int) — ID пользователя
- `$messageBody` (NewMessageBody|RawModel|string) — тело сообщения
- `$disableLinkPreview` (bool) — отключение предпросмотра ссылок (по умолчанию `false`)

### sendMessage

Универсальный метод. Требует указания либо `$userId`, либо `$chatId` (но не обоих одновременно):

```php
// Отправка пользователю
$result = $client->sendMessage(userId: $userId, chatId: null, messageBody: 'Привет!');

// Отправка в чат
$result = $client->sendMessage(userId: null, chatId: $chatId, messageBody: 'Привет, чат!');
```

Параметры:

- `$userId` (int|null) — ID пользователя
- `$chatId` (int|null) — ID чата
- `$messageBody` (NewMessageBody|RawModel|string) — тело сообщения
- `$disableLinkPreview` (bool) — отключение предпросмотра ссылок (по умолчанию `false`)

> Один из параметров `$userId` или `$chatId` должен быть не-null. Оба одновременно — ошибка.

### sendScheduledMessageToChat

Планирует отправку сообщения в групповой чат или поста в канал. Для публикации в канале боту нужно право `write`.

```php
use DateTimeImmutable;
use MaxMessenger\Bot\Model\Request\NewScheduledMessageBody;

$body = NewScheduledMessageBody::make(scheduledAt: new DateTimeImmutable('+15 minutes'), text: 'Привет, чат!');
$result = $client->sendScheduledMessageToChat($chatId, $body);
```

Параметры:

- `$chatId` (int) — идентификатор чата или канала
- `$messageBody` (NewScheduledMessageBody|RawModel) — содержимое и время отправки
- `$disableLinkPreview` (bool) — отключение предпросмотра ссылок (по умолчанию `false`)

### sendScheduledMessageToUser

Планирует отправку сообщения в диалог с пользователем.

```php
use DateTimeImmutable;
use MaxMessenger\Bot\Model\Request\NewScheduledMessageBody;

$body = NewScheduledMessageBody::make(scheduledAt: new DateTimeImmutable('+15 minutes'), text: 'Привет!');
$result = $client->sendScheduledMessageToUser($userId, $body);
```

Параметры:

- `$userId` (int) — идентификатор пользователя
- `$messageBody` (NewScheduledMessageBody|RawModel) — содержимое и время отправки
- `$disableLinkPreview` (bool) — отключение предпросмотра ссылок (по умолчанию `false`)

### sendScheduledMessage

Планирует отправку сообщения или поста, когда получатель определяется во время выполнения.
Вам нужно передать один из параметров `$userId` и `$chatId`, а для второго указать `null`.

```php
use DateTimeImmutable;
use MaxMessenger\Bot\Model\Request\NewScheduledMessageBody;

$body = NewScheduledMessageBody::make(scheduledAt: new DateTimeImmutable('+15 minutes'), text: 'Привет!');

// Отправка пользователю
$result = $client->sendScheduledMessage(userId: $userId, chatId: null, messageBody: $body);

// Отправка в чат
$result = $client->sendScheduledMessage(userId: null, chatId: $chatId, messageBody: $body);
```

Параметры:

- `$userId` (int|null) — идентификатор пользователя
- `$chatId` (int|null) — идентификатор чата или канала
- `$messageBody` (NewScheduledMessageBody|RawModel) — содержимое и время отправки
- `$disableLinkPreview` (bool) — отключение предпросмотра ссылок (по умолчанию `false`)

## Создание сообщения

### Простое текстовое сообщение

Сообщение можно передать как строку:

```php
$client->sendMessageToUser($userId, 'Привет!');
```

Поддерживается перенос строк:

```php
$client->sendMessageToUser($userId, "Первая строка\nВторая строка");
```

### Через NewMessageBody

Для более сложных сценариев используйте класс `NewMessageBody`:

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::make('Привет!');
$client->sendMessageToUser($userId, $message);
```

Или через fluent-интерфейс:

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->setText('Привет!')
    ->setNotify(false); // Без уведомления
    
$client->sendMessageToUser($userId, $message);
```

> **`make()`** требует указания обязательных параметров в конструкторе.<br>
> **`new()`** позволяет создавать объект без обязательных параметров и задавать их позже.

### Особенности отложенных сообщений

При обработке времени отправки сервер отбрасывает секунды. Минимальное время отправки в SDK — начало следующей минуты.
Если наступила минута `scheduled_at`, сообщение уже отправлено.

`scheduled_at` задаёт запланированное время отправки в миллисекундах Unix. Несколько сообщений могут иметь одинаковое
значение `scheduled_at`. МАКС использует внутреннее время запланированной отправки для порядка публикации и сортирует
по нему список отложенных сообщений при выборке по чату. Это время может отличаться от `scheduled_at`. Оно закодировано
в `mid` и извлекается из старших 48 бит `seq`. Формат идентификатора описан в разделе
[«Разбор mid»](MessageIdParser.md#разбор-mid).

При редактировании сообщения с сохранением времени отправки `mid` остаётся прежним. Изменение `scheduled_at` меняет
`mid` и `seq`. После публикации МАКС присваивает сообщению новый `mid` с реальным временем отправки сообщения.

Исходный идентификатор доступен через `CreatedMessage::getScheduledMid()` или `MessageCreatedEvent::getScheduledMid()`.

## Форматирование текста

Поддерживается markdown-форматирование и HTML-форматирование:

```php
use MaxMessenger\Bot\Model\Enum\TextFormat;
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->setText("**Жирный**\n*курсив*\n++подчёркнутый++\n~~зачёркнутый~~\n`моноширинный`")
    ->setFormat(TextFormat::Markdown);

$client->sendMessageToUser($userId, $message);
```

Заголовок в Markdown задаётся строкой `# Заголовок`. В HTML можно использовать `<h1>`:

```php
$message = NewMessageBody::make('<h1>Заголовок</h1>', format: TextFormat::Html);
$client->sendMessageToUser($userId, $message);
```

### Цитаты в форматированном тексте

В Markdown в конце цитаты должна быть завершающая пустая строка. Сервер убирает её из `body.text` ответа:

```php
$message = NewMessageBody::make("> Цитата\n\n[Ссылка](https://dev.max.ru/)", format: TextFormat::Markdown);
```

В HTML цитату завершает `</blockquote>`. Пустая строка после неё не нужна:

```php
$message = NewMessageBody::make(
    "<blockquote>Цитата</blockquote>\n<a href=\"https://dev.max.ru/\">Ссылка</a>",
    format: TextFormat::Html,
);
```

Клиент показывает цитату в обоих форматах, но в проверенных ответах сервер не вернул элемент `quote` в `body.markup`.

Многострочный моноширинный блок:

```php
use MaxMessenger\Bot\Model\Enum\TextFormat;
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::make(
    "```\nМногострочный\nкод\n```",
    format: TextFormat::Markdown
);
$client->sendMessageToUser($userId, $message);
```

Ссылки в markdown:

```php
use MaxMessenger\Bot\Model\Enum\TextFormat;
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->setText("[Документация](https://dev.max.ru/docs-api)\n[Пользователь](max://user/12345678)")
    ->setFormat(TextFormat::Markdown);
```

> Для ссылки на пользователя необходимо указать реальное имя как в профиле, иначе ссылка не отобразится.

Доступные форматы (`TextFormat`):

- `TextFormat::Markdown` — markdown-форматирование
- `TextFormat::Html` — HTML-форматирование

## Ссылки в сообщениях

### Ответ на сообщение

Чтобы ответить на существующее сообщение, используйте `setReplyLink()`:

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->setText('Это ответ')
    ->setReplyLink($messageId); // mid, например 'mid.abc123'

$client->sendMessageToUser($userId, $message);
```

Можно передать объект `Message` или `MessageBody`:

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->setText('Это ответ')
    ->setReplyLink($origMessage); // объект Message или MessageBody
```

### Пересылка сообщения

Для пересылки используйте `setForwardLink()`:

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->setText('Пересланное сообщение')
    ->setForwardLink($messageId);

$client->sendMessageToChat($chatId, $message);
```

## Вложения

> Загрузка медиафайлов на серверы МАКС и получение токена вложения описаны в разделе
> [Загрузка медиафайлов](UploadingFiles.md).

`NewMessageBody` поддерживает различные типы вложений через методы `add*Attachment()`.

### Изображения

**Из внешнего URL:**

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->setText('Смотри!')
    ->addUrlImageAttachment('https://example.com/image.jpg');
```

**Из ранее загруженного вложения (по токену):**

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->addImageAttachment($imageToken);
```

### Видео

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->addVideoAttachment($videoToken);
```

### Аудио

Аудио можно отправить вместе с клавиатурой с кнопками:

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->addAudioAttachment($audioToken);
```

### Файлы

К сообщению можно прикрепить один файл и одну клавиатуру с кнопками.
Файл нельзя сочетать с изображениями, видео или другими файлами:

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->addFileAttachment($fileToken);
```

### Стикеры

Стикер можно отправить с клавиатурой, в одном запросе можно отправить только один стикер:

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->addStickerAttachment($stickerCode);
```

### Геолокация

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->addLocationAttachment(55.7558, 37.6173); // широта, долгота
```

### Контакт

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

// По ID пользователя
$message = NewMessageBody::new()
    ->addContactAttachment(contactId: 12345);

// С vCard-данными
$message = NewMessageBody::new()
    ->addContactAttachment(vcfInfo: 'BEGIN:VCARD...');
```

### Предпросмотр ссылки

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->addShareAttachment('https://example.com');
```

## Клавиатуры

### Inline-клавиатура

Inline-клавиатура отображается под сообщением. Поддерживается до 210 кнопок в 30 рядах (до 7 кнопок в ряду).
Если в ряду есть кнопка типа `link`, `open_app`, `request_geo_location` или `request_contact`, в нём может быть не
больше 3 кнопок. Это ограничение SDK не проверяет: он следит только за числом рядов и общим лимитом в 7 кнопок.

Текст кнопки должен содержать от 1 до 128 символов.
Чтобы он отображался полностью, рекомендуется выбирать длину текста с учётом количества кнопок в ряду:

| Кнопок в ряду | Рекомендуемая длина текста |
|---------------|----------------------------|
| Одна          | До 20 символов             |
| Две           | До 10 символов             |
| Три           | До 5 символов              |
| Четыре        | До 3 символов              |

SDK проверяет длину текста от 1 до 128 символов; рекомендации по отображению учитывает вызывающий код.

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->setText('Выберите действие:');

$keyboard = $message->addInlineKeyboard();

// Добавление кнопок
$keyboard
    ->addCallbackButton('Да', 'action_yes')
    ->addCallbackButton('Нет', 'action_no')
    ->newRow()
    ->addLinkButton('Подробнее', 'https://example.com');

$client->sendMessageToUser($userId, $message);
```

Или с готовым массивом кнопок:

```php
use MaxMessenger\Bot\Model\Request\CallbackButton;
use MaxMessenger\Bot\Model\Request\LinkButton;
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$keyboard = [
    [
        CallbackButton::make('Да', 'action_yes'),
        CallbackButton::make('Нет', 'action_no'),
    ],
    [
        LinkButton::make('Подробнее', 'https://example.com'),
    ],
];

$message = NewMessageBody::new()
    ->setText('Выберите:')
    ->addInlineKeyboardAttachment($keyboard);

$client->sendMessageToUser($userId, $message);
```

### Типы кнопок

| Класс                      | Где использовать | Описание                                            |
|----------------------------|------------------|-----------------------------------------------------|
| `CallbackButton`           | Inline           | Отправляет callback боту с payload                  |
| `ClipboardButton`          | Inline           | Копирует текст в буфер обмена                       |
| `LinkButton`               | Inline           | Открывает URL                                       |
| `MessageButton`            | Inline           | Отправляет текст кнопки в чат от имени пользователя |
| `OpenAppButton`            | Inline           | Запускает мини-приложение                           |
| `RequestContactButton`     | Inline           | Запрашивает контакт пользователя                    |
| `RequestGeoLocationButton` | Inline           | Запрашивает геолокацию                              |

Пример запуска мини-приложения:

```php
$keyboard->addOpenAppButton(
    text: 'Открыть приложение',
    webApp: 'my_bot_username',
    payload: 'param=value'
);
```

## Отправка из обработчиков событий

### Методы reply

События `MessageCreatedEvent` и `MessageEditedEvent` имеют метод `reply()`:

```php
use MaxMessenger\Bot\MaxBot\Event\MessageCreatedEvent;

$bot->onMessageCreated(function (MessageCreatedEvent $event) {
    // Простой ответ
    $event->reply('Сообщение получено');
    
    // Ответ с цитатой оригинального сообщения
    $event->reply('Ответ с цитатой', asReply: true);
});
```

Для событий с callback (`MessageCallbackEvent`) доступен метод `answer()`:

```php
use MaxMessenger\Bot\MaxBot\Event\MessageCallbackEvent;

$bot->onMessageCallback(function (MessageCallbackEvent $event) {
    // Ответ с обновлённым сообщением
    $event->answer('Текст ответа');
});
```

### Методы sendMessageToChat / sendMessageToUser

Доступны в событиях, где можно отправить сообщение:

```php
// Ответ пользователю
$event->sendMessageToUser('Привет!');

// Ответ в чат
$event->sendMessageToChat('Всем привет!');

// Отключение превью ссылок
$event->sendMessageToUser('https://example.com', disableLinkPreview: true);
```

### Методы forwardToChat / forwardToUser

События `MessageCreatedEvent` и `MessageEditedEvent` позволяют переслать сообщение:

```php
// Переслать в другой чат
$event->forwardToChat($targetChatId);

// Переслать пользователю
$event->forwardToUser($targetUserId);
```

## Уведомления и оповещения

### Без уведомления

По умолчанию сообщение отправляет уведомление участникам. Для отправки без уведомления:

```php
use MaxMessenger\Bot\Model\Request\NewMessageBody;

$message = NewMessageBody::new()
    ->setText('Тихое сообщение')
    ->setNotify(false);
```

В канал сообщение с `setNotify(false)` отправить нельзя — сервер отвечает ошибкой
`errors.send-message.channel-notify`. Для постов в каналах оставляйте значение по умолчанию.

### Действия бота

Перед отправкой вы можете показать действие «бот печатает»:

```php
use MaxMessenger\Bot\Model\Enum\SenderAction;

$client->sendAction($chatId, SenderAction::TypingOn);
$client->sendAction($chatId, SenderAction::SendingPhoto);
$client->sendAction($chatId, SenderAction::SendingVideo);
$client->sendAction($chatId, SenderAction::SendingAudio);
$client->sendAction($chatId, SenderAction::SendingFile);
```

**Пометка сообщений как прочитанных:**

```php
use MaxMessenger\Bot\Model\Enum\SenderAction;

$client->sendAction($chatId, SenderAction::MarkSeen);
```

Действие `MarkSeen` полезно при обработке входящих сообщений, чтобы показать пользователю,
что бот прочитал его сообщение:

```php
use MaxMessenger\Bot\MaxBot\Event\MessageCreatedEvent;
use MaxMessenger\Bot\Model\Enum\SenderAction;

$bot->onMessageCreated(function (MessageCreatedEvent $event) {
    // Помечаем сообщение как прочитанное
    $event->sendActionToChat(SenderAction::MarkSeen);
    
    // Затем отвечаем
    $event->reply('Сообщение прочитано');
});
```

Метод `sendActionToChat()` есть у событий, после которых бот может написать в тот же чат или диалог
(трейд `SendMessageToChatTrait`). Подробнее — в разделе [Обработка событий бота](ProcessingEvents.md).

Или через объект:

```php
use MaxMessenger\Bot\Model\Enum\SenderAction;
use MaxMessenger\Bot\Model\Request\ActionRequestBody;

$client->sendAction($chatId, new ActionRequestBody(SenderAction::TypingOn));
$client->sendAction($chatId, new ActionRequestBody(SenderAction::MarkSeen));
```

## Ограничения частоты

В один диалог, групповой чат или канал можно отправлять не более двух сообщений в секунду. Такой же лимит действует
на редактирование и удаление сообщений, а также на ответы на нажатия кнопок (`answerOnCallback()`).

При превышении лимита сообщения следует ставить в очередь или делать задержку перед отправкой, иначе сервер ответит
ошибкой `TooManyRequestsException` (429).

## Обработка ошибок

Метод `sendMessage()` автоматически повторяет запрос при ошибке неготовности вложения (`attachment.not.ready`).
По умолчанию задержки берутся из общего расписания `$apiConfig->retryAttempts`.
Если ошибка сохраняется после всех повторов, клиент выбрасывает `BadRequestException`.
Отдельное расписание повторов для неготовых вложений можно задать через `setAttachmentRetryAttempts()`.
Этот метод принимает интервалы в миллисекундах, позволяет отключить повторы или вернуться к общему расписанию
`$apiConfig->retryAttempts`.

```php
$apiConfig->setAttachmentRetryAttempts([1000, 2000]); // отдельное расписание, мс
$apiConfig->setAttachmentRetryAttempts([]);           // отключить повторы
$apiConfig->setAttachmentRetryAttempts(null);         // использовать общее расписание
```

Для больших вложений поставьте загрузку и отправку сообщения в фоновую очередь, чтобы обработчик обновления мог сразу
вернуть ответ. Для API-клиента фоновой задачи вы можете задать отдельное расписание с более длинными паузами при
`attachment.not.ready`, например 5, 10, 20, 40, 80, 160, 320, 640 и 1280 секунд:

```php
$apiConfig->setAttachmentRetryAttempts([5000, 10000, 20000, 40000, 80000, 160000, 320000, 640000, 1280000]);
```

При сетевых ошибках и ответах с кодами `429`, `500`, `502`, `503`, `504` `MaxHttpClient` повторяет HTTP-запрос.
По умолчанию задержки для всех HTTP-методов берутся из общего расписания `$apiConfig->retryAttempts`.
Повторы запросов `POST` можно настроить отдельно, отключить или выполнять по общему расписанию:

```php
$apiConfig->setPostRetryAttempts([1000, 2000]); // отдельное расписание, мс
$apiConfig->setPostRetryAttempts([]);           // отключить повторы POST
$apiConfig->setPostRetryAttempts(null);         // использовать общее расписание
```

После исчерпания попыток исключение передаётся вашему коду. Расписание для `attachment.not.ready`
не зависит от `postRetryAttempts`.

При других ошибках исключение выбрасывается сразу:

- `BadRequestException` — неверный запрос (400)
- `UnauthorizedException` — неавторизован (401)
- `ForbiddenException` — доступ запрещён (403): пользователь приостановил бота, удалил чат или канал с ботом,
  бот не является администратором чата или канала либо у него недостаточно прав
- `NotFoundException` — ресурс не найден (404)
- `TooManyRequestsException` — слишком много запросов (429), после исчерпания повторных попыток

Полный список исключений — в разделе [API-клиент](ApiClient.md#ошибки).

## Ответ метода

Методы отправки возвращают объект `SendMessageResult`, содержащий созданное сообщение:

```php
$result = $client->sendMessageToUser($userId, 'Привет!');

// Получение информации о сообщении
$message = $result->getMessage();

// ID сообщения
$messageId = $message->getBody()->getMid();

// ID чата
$chatId = $message->getRecipient()->getChatId();
```

`SendMessageResult::getMessage()` возвращает объект `Message` со всей информацией о созданном сообщении.

Методы планирования отправки возвращают `SendScheduledMessageResult`. Его метод `getMessage()` возвращает
`ScheduledMessage` с идентификатором и запланированным временем отправки.

```php
$result = $client->sendScheduledMessageToChat($chatId, $body);
$message = $result->getMessage();
$messageId = $message->getBody()->getMid();
$scheduledAt = $message->getScheduledAt();
```

При отправке МАКС присваивает сообщению новый идентификатор и передаёт его в обновлении `message_created`.
[Жизненный цикл отложенного сообщения в API MAX](https://dev.max.ru/docs-api/use-cases/scheduled-messages/).

## Редактирование сообщений

Метод `editMessage` принимает ID сообщения как строкой, так и объектом `Message` или `MessageBody`. Во втором случае ID
сообщения (`mid`) будет извлечён автоматически, поэтому вы можете передать объект из `SendMessageResult`
напрямую, не вызывая `getBody()->getMid()`:

```php
$result = $client->sendMessageToUser($userId, 'Привет!');

// Объект `Message` передаётся напрямую — извлекать `mid` вручную не нужно
$client->editMessage($result->getMessage(), 'Обновлённый текст');
```

По документации МАКС срок редактирования составляет 7 суток с момента отправки. На 22.12.2026 фактический срок
редактирования зависит от типа чата. Подробности приведены в описании [`editMessage()`](ApiClient.md#editmessage).

Метод `editScheduledMessage()` меняет содержимое или время отправки отложенного сообщения или поста.
Передайте идентификатор (`mid`), объект `ScheduledMessage` или `MessageBody` и новые данные в `NewScheduledMessageBody`
или `RawModel`. Если время отправки изменилось, МАКС присваивает сообщению новый идентификатор.
Для следующих запросов используйте объект, который вернул метод, или его `mid`.

## Удаление сообщений

Метод `deleteMessage()` удаляет отправленное сообщение в диалоге или групповом чате либо опубликованный пост в канале.
Он принимает идентификатор (`mid`) в виде строки либо объект `Message` или `MessageBody`.
Объект из `SendMessageResult` можно передать напрямую.

```php
$result = $client->sendMessageToUser($userId, 'Привет!');
$client->deleteMessage($result->getMessage());
```

Метод `deleteScheduledMessage()` отменяет запланированную отправку сообщения или поста.
Передайте его текущий идентификатор (`mid`), объект `ScheduledMessage` или его `MessageBody`.
После отправки используйте `deleteMessage()` с идентификатором отправленного сообщения.

## Комментарии к постам в канале

Комментарии — отдельная группа методов. Они не поддерживают вложения и пересылку,
а текст комментария обязателен и не может быть пустой строкой.

Права бота для работы с комментариями:

- **Отправка** — бот должен быть администратором канала с правом `write`, а комментарии должны быть включены
  в настройках канала.
- **Чтение** — требуется право `read_all_messages`.
- **Удаление чужих комментариев** — требуется право `delete`.
- **Редактирование комментариев от имени канала** — требуется право `edit`. Без него бот может редактировать
  только свои комментарии.

```php
use MaxMessenger\Bot\Model\Request\NewCommentBody;

// Отправка комментария к посту
$result = $client->sendComment($postId, 'Комментарий бота');
$comment = $result->getMessage();

// Ответ на другой комментарий
$client->sendComment($postId, (new NewCommentBody('Отвечаю'))->setReplyLink($comment));

// Последние 50 комментариев к посту
foreach ($client->getComments($postId)->getMessages() as $item) {
    echo $item->getText(), "\n";
}

// Конкретные комментарии по их ID
$client->getComments($postId, [$comment->getBody()->getMid()]);

// Комментарии за промежуток времени (Unix-время в миллисекундах)
$client->getComments($postId, before: $comment->getTimestampRaw(), count: 10);

// Один комментарий по ID
$client->getCommentById($postId, $comment);

// Удаление комментария
$client->deleteComment($postId, $comment);
```

Все методы принимают ID поста и ID комментария как строкой, так и объектом — `Message`/`MessageBody` для поста
и `CommentMessage`/`CommentMessageBody` для комментария, — извлекая `mid` автоматически.

Метод `getComments` возвращает последние `$count` комментариев (по умолчанию 50, максимум 100) из указанного промежутка
времени. API не возвращает маркер следующей страницы. Для перебора вы можете сдвигать границы `$before` и `$after`.
