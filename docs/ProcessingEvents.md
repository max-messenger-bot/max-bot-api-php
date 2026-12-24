# Обработка событий бота

## Введение

**События бота** формально относятся к боту `MaxBot`, но на самом деле, никаким образом от него не зависят и могут
существовать сами по себе.

**События бота** создаются ботом в процессе [обработки событий](ProcessingUpdates.md). Каждое событие с сервера
преобразуется в объект соответствующего класса **события бота**, который передаётся в обработчики.

Об обработке **команд** читайте в разделе [Обработка команд](ProcessingCommands.md).

Об обработке **нажатий кнопок** читайте в разделе [Обработка нажатий кнопок](ProcessingCallbacks.md).

**Связанная документация:**

- [Примеры обработки обновлений](Examples/ProcessingUpdates.md)
- [Примеры обработки событий бота](Examples/ProcessingEvents.md)
- [Примеры обработки команд](Examples/ProcessingCommands.md)
- [Примеры обработки нажатий кнопок](Examples/ProcessingCallbacks.md)

## Типы событий

Каждому типу события из API Max соответствует свой класс события бота:

| Класс события                     | Описание                           |
|-----------------------------------|------------------------------------|
| `BotAddedToChatEvent`             | Бот добавлен в чат или канал       |
| `BotAdminPermissionsChangedEvent` | Изменены права бота-администратора |
| `BotRemovedFromChatEvent`         | Бот удалён из чата или канала      |
| `BotStartedEvent`                 | Начат диалог с ботом               |
| `BotStoppedEvent`                 | Диалог с ботом приостановлен       |
| `ChatTitleChangedEvent`           | Изменён заголовок чата             |
| `CommentCreatedEvent`             | Новый комментарий к посту в канале |
| `CommentEditedEvent`              | Комментарий отредактирован         |
| `CommentRemovedEvent`             | Комментарий удалён                 |
| `DialogClearedEvent`              | Диалог очищен                      |
| `DialogMutedEvent`                | Уведомления выключены              |
| `DialogRemovedEvent`              | Диалог удалён                      |
| `DialogUnmutedEvent`              | Уведомления включены               |
| `MessageCallbackEvent`            | Нажата callback-кнопка в сообщении |
| `MessageCreatedEvent`             | Новое сообщение в чате             |
| `MessageEditedEvent`              | Сообщение отредактировано          |
| `MessageRemovedEvent`             | Сообщение удалено                  |
| `ScheduledMessageCreatedEvent`    | Создан отложенный пост в канале    |
| `ScheduledMessageEditedEvent`     | Изменён отложенный пост в канале   |
| `ScheduledMessageFailedEvent`     | Ошибка отправки отложенного поста  |
| `ScheduledMessageRemovedEvent`    | Удалён отложенный пост в канале    |
| `UnknownEvent`                    | Неизвестное событие                |
| `UserAddedToChatEvent`            | Пользователь добавлен в чат        |
| `UserRemovedFromChatEvent`        | Пользователь удалён из чата        |

Если у вас по одному обработчику на каждый тип **события**, вам не нужно разбираться в **статусах событий**.
В противном случае обязательно ознакомьтесь с разделом [«Статус события»](#статус-события).

## Добавление обработчиков

### Регистрация методов объекта через атрибуты

Для каждого метода `on*` класса `MaxBot` есть одноимённый атрибут с заглавной буквы
в пространстве имён `MaxMessenger\Bot\MaxBot\Attribute`: `On`, `OnMessageCreated`, `OnCommand`,
`OnCallback`, `OnCallbackJson`, `OnPrepare`, `OnException` и остальные.

Чтобы зарегистрировать по атрибутам методы объекта без конфигуратора, вам нужно передать его в `registerHandlers()`.
Регистрируются публичные методы, отмеченные атрибутами, включая унаследованные.
Один метод может иметь несколько атрибутов, включая повторяющиеся.

```php
use MaxMessenger\Bot\MaxBot\Attribute\OnCommand;
use MaxMessenger\Bot\MaxBot\Attribute\OnMessageCreated;
use MaxMessenger\Bot\MaxBot\Event\MessageCreatedEvent;

final class CommandAndMessageHandlers
{
    #[OnCommand('start')]
    #[OnCommand('help')]
    public function command(MessageCreatedEvent $event, string $command, ?string $payload): void
    {
        $event->sendMessageToUser('Команда: ' . $command);
    }

    #[OnMessageCreated]
    public function message(MessageCreatedEvent $event): void
    {
        $event->sendMessageToUser('Сообщение получено');
    }
}

$bot->registerHandlers(new CommandAndMessageHandlers());
```

Параметры атрибутов повторяют параметры соответствующих `on*` методов без `$handler`:
`#[On(UpdateType::MessageCreated)]`, `#[OnCallback('like')]`, `#[OnCallbackJson('save')]`. Аргументы и возвращаемое
значение метода обрабатываются так же, как при регистрации замыкания через соответствующий `on*` метод.

- `#[OnContact]` обрабатывает новые и отредактированные сообщения с прикреплённым контактом. Обработчик принимает
  `MessageCreatedEvent|MessageEditedEvent` и регистрируется в очередях `onMessageCreated()` и `onMessageEdited()`.
- `#[OnSelfContact]` обрабатывает новые сообщения с подтверждённым контактом отправителя и передаёт
  `MessageCreatedEvent`.

Примеры с `onMessageCreated()` приведены в разделе
[«Обработка контакта от пользователя»](Examples/ProcessingEvents.md#обработка-контакта-от-пользователя).

#### Порядок регистрации обработчиков

`#[OnMessageCreated(prepend: true)]` добавляет обработчик в начало очереди создания сообщений.

Атрибут `#[RegisterAfter('имяМетода')]` регистрирует указанный обработчик перед текущим. Укажите имя публичного метода
того же объекта. На указанном методе должен быть хотя бы один атрибут обработчика, например `#[OnMessageCreated]`.
Если сначала нужно зарегистрировать несколько методов, вы можете указать несколько атрибутов `#[RegisterAfter]`.

В этом примере обработчик подтверждённого контакта регистрируется раньше общего обработчика контактов.

```php
use MaxMessenger\Bot\MaxBot\Attribute\OnContact;
use MaxMessenger\Bot\MaxBot\Attribute\OnSelfContact;
use MaxMessenger\Bot\MaxBot\Attribute\RegisterAfter;
use MaxMessenger\Bot\MaxBot\Event\MessageCreatedEvent;
use MaxMessenger\Bot\MaxBot\Event\MessageEditedEvent;

final class ContactHandlers
{
    #[OnContact]
    #[RegisterAfter('handleSelfContact')]
    public function handleContact(MessageCreatedEvent|MessageEditedEvent $event): void
    {
        $event->reply('Контакт получен.');
    }

    #[OnSelfContact]
    public function handleSelfContact(MessageCreatedEvent $event): void
    {
        $event->reply('Ваш контакт подтверждён.');
    }
}

$bot->registerHandlers(new ContactHandlers());
```

Если бот обнаружит ошибку в зависимостях, он остановит регистрацию. Уже добавленные обработчики останутся.

### Конфигуратор бота

Для настройки бота кодом вы можете реализовать интерфейс `MaxMessenger\Bot\Contract\BotConfiguratorInterface`.
Если передать такой объект в `registerHandlers()`, бот вызовет его метод `configure(MaxBot $bot): void`.

Чтобы внутри `configure()` зарегистрировать по атрибутам методы самого конфигуратора, вам нужно вызвать
`$bot->registerHandlersByAttributes($this)`.

### on — обработчик типа обновления

Регистрирует обработчик для определённого типа обновления.

```php
use MaxMessenger\Bot\MaxBot;
use MaxMessenger\Bot\Model\Enum\UpdateType;
use MaxMessenger\Bot\MaxBot\Event\MessageCreatedEvent;

$bot = new MaxBot('your-access-token', 'your-secret', useRussianTrustedCaCertificates: true);

$bot->on(UpdateType::MessageCreated, function (MessageCreatedEvent $event): void {
    // Обработка нового сообщения
});
```

### Специфичные обработчики событий

Обработчики конкретных типов событий можно зарегистрировать следующими методами:

```php
use MaxMessenger\Bot\MaxBot\Event\MessageCreatedEvent;
use MaxMessenger\Bot\MaxBot\Event\MessageEditedEvent;
use MaxMessenger\Bot\MaxBot\Event\MessageCallbackEvent;

// Обработка новых сообщений
$bot->onMessageCreated(function (MessageCreatedEvent $event): void {
    // Обработка нового сообщения
});

// Обработка отредактированных сообщений
$bot->onMessageEdited(function (MessageEditedEvent $event): void {
    // Обработка отредактированного сообщения
});

// Обработка нажатий кнопок
$bot->onMessageCallback(function (MessageCallbackEvent $event): void {
    // Обработка нажатия кнопки
});
```

У `onMessageCreated()` параметр `prepend: true` добавляет обработчик в начало очереди создания сообщений.
По умолчанию обработчик добавляется в конец.

Доступные методы:

- Сообщения — `onMessageCreated`, `onMessageEdited`, `onMessageRemoved`, `onMessageCallback`.
- Комментарии — `onCommentCreated`, `onCommentEdited`, `onCommentRemoved`.
- Бот — `onBotStarted`, `onBotStopped`, `onBotAddedToChat`, `onBotRemovedFromChat`, `onBotAdminPermissionsChanged`.
- Чаты и диалоги — `onChatTitleChanged`, `onDialogCleared`, `onDialogMuted`, `onDialogUnmuted`, `onDialogRemoved`.
- Отложенные сообщения — `onScheduledMessageCreated`, `onScheduledMessageEdited`, `onScheduledMessageFailed`,
  `onScheduledMessageRemoved`.
- Участники — `onUserAddedToChat`, `onUserRemovedFromChat`.
- Неизвестные события — `onUnknown`.

### onFallback — обработчик не обработанных событий

Регистрирует обработчик, который вызывается только если событие не было обработано другими списками.

```php
$bot->onFallback(function (BaseEvent $event): void {
    // Обработка события, которое не обработано другими обработчиками
});
```

### onPrepare — предварительный обработчик

Регистрирует предварительный обработчик, вызываемый для всех событий первым.

```php
$bot->onPrepare(function (BaseEvent $event): void {
    // Предварительная обработка всех событий
    // Можно записать данные в $event->userData
    $event->userData['processedAt'] = time();
});
```

Предварительный обработчик, как и основные обработчики, может отметить событие как обработанное. Это может быть
использовано, например, для временного отключения обработки событий во время технических работ или для глобальной
фильтрации событий.

```php
$maintenanceMode = true; // Флаг режима обслуживания

$bot->onPrepare(function (BaseEvent $event) use ($maintenanceMode): bool {
    if ($maintenanceMode) {
        // В режиме обслуживания отмечаем все события как обработанные
        return true;
    }

    return false; // В обычном режиме продолжаем обработку
});
```

### onFinal — финальный обработчик

Регистрирует финальный обработчик, вызываемый для всех событий последним (включая уже обработанные).

```php
$bot->onFinal(function (BaseEvent $event): void {
    // Финальная обработка всех событий
    // Вызывается всегда, независимо от статуса события
});
```

### onException — обработчик исключений

Регистрирует обработчик исключений, возникших при обработке событий.

```php
use MaxMessenger\Bot\MaxBot\Event\BaseEvent;
use Throwable;

$bot->onException(function (Throwable $exception, BaseEvent $event): bool {
    // Обработка исключения
    // Можно изменить статус события

    return true; // Отмечаем событие как обработанное, исключение не будет выброшено
});
```

Дополнительная документация: [Обработка ошибок в обработчиках событий](HandlingErrorsInEventHandlers.md)

## Статус события

У **события** есть статус, хранящийся в публичном свойстве `$isHandled`.

Статус может иметь 3 состояния:

- `true` — Событие обработано
- `false` — Событие не обработано
- `null` — Событие не обработано

Если обработчик завершился без возвращаемого значения и явно не изменил статус, он определяется параметром
`$defaultIsHandled`: по умолчанию `true`. При обходе списков Prepare и Final метод `MaxBot::handleEvent()`
явно передаёт `null`. Прямой вызов `BaseEvent::handle()` также использует `true`.

Если **событие** отмечается **обработанным**, обработка другими обработчиками не производится.

Статус **события** внутри обработчика можно менять следующими способами:

- Вернуть из обработчика `true` или `false`
- Завершить обработчик без возвращаемого значения: статус по умолчанию зависит от списка
- Напрямую изменить публичное свойство `$event->isHandled`
- Вызвать методы **события** `$event->markAsHandled()` или `$event->markAsUnhandled()`
- Вызвать методы **события** `$event->break()` или `$event->continue()`
- Вызвать статический метод `Event::break()` или `Event::continue()`

## Прерывание обработки события

Прервать обработку события можно следующими способами:

- Используя `return` в обработчике
    - Если при выходе из обработчика вернуть `true` или `false`, это значение будет сохранено в статус **события**
    - Завершение без возвращаемого значения по умолчанию отмечает событие обработанным в обычных списках;
      в Prepare и Final статус остаётся `null` и обход списка продолжается
- Используя методы `BaseEvent`
    - `$event->break()` — Завершит обработку **события** и установит статус **события** в `true`
    - `$event->continue()` — Завершит обработку **события** и установит статус **события** в `false`
    - `$event->exit()` — Завершит обработку **события** не меняя статус **события**
- Используя класс обёртку для служебных исключений `EventException`
    - `Event::break()` — Завершит обработку **события** и установит статус **события** в `true`
    - `Event::continue()` — Завершит обработку **события** и установит статус **события** в `false`
    - `Event::exit()` — Завершит обработку **события** не меняя статус **события**

## Порядок обработки списков

В классе `MaxBot` есть **списки** обработчиков **событий**:

- **Prepare Handlers** — Список предварительных обработчиков
- **Event Handlers** — Обработчики, сгруппированные по классу **события**
- **Typed Handlers** — Обработчики, сгруппированные по типу **обновления**
- **Fallback Handlers** — Список обработчиков для **событий**, которые не были обработаны другими списками
- **Final Handlers** — Список финальных обработчиков
- **Exception Handlers** — Обработчики исключений, возникших при обработке **событий**

Порядок обработки списков:

1. Для всех **событий** запускаются обработчики из списка **Prepare Handlers**
2. Для соответствующих классов **событий** запускаются обработчики из списка **Event Handlers**
3. Для соответствующих типов **обновлений** запускаются обработчики из списка **Typed Handlers**
4. Для всех **событий** запускаются обработчики из списка **Fallback Handlers**
5. Для всех **событий** (*включая уже обработанные*) запускаются обработчики из списка **Final Handlers**

### Prepare Handlers

Обработчики предварительной обработки событий.

Тут вы можете обработать все входящие события, произвести предварительную обработку или проверку. На всех этапах
обработки вам доступен массив вспомогательных данных события `$event->userData`. Данные из этого массива доступны
другим обработчикам того же события.

### Event Handlers

Обработчики событий, разделённые по классам событий.

Получая события в этом списке, вы всегда будете точно знать, какой класс у обрабатываемого события.

### Typed Handlers

Обработчики событий, разделённые по типу обновления.

### Fallback Handlers

Обработчики всех ранее не обработанных событий.

### Final Handlers

Финальные обработчики.

Вызываются всегда, независимо от того, было обработано событие или нет.

### Exception Handlers

Если в процессе обработки **событий** возникло необработанное исключение, запускаются обработчики из списка
`Exception Handlers`.

> Все обработчики списка будут запущены независимо от статуса события.

Статус события можно менять описанными выше способами.

- Если ни один обработчик исключений не поменял статус **события** на `true` или `false`,
  то исключение будет выброшено дальше
- Если хоть один обработчик исключений поменял статус на `true`, **событие** будет отмечено обработанным
- В остальных случаях обработка **события** будет продолжена другими обработчиками

## Получение статуса события

В начале обработки каждым обработчиком, `BaseEvent::$isHandled` будет содержать значение,
актуальное на момент генерации исключения.

Узнать, было ли обработано событие, можно по свойству `BaseEvent::$handledIn`.
Если событие не было обработано, данное свойство будет содержать `null`.

Список, в котором обрабатывалось событие в момент ошибки, можно определить по свойству
`BaseEvent::$currentHandlerListType`.

## Реакция на события

Каждый класс события предоставляет вспомогательные методы для упрощения работы.
Ниже описаны методы для каждого типа события.

### BaseEvent (базовый класс)

Все события наследуют от `BaseEvent` и имеют следующие методы:

| Метод               | Возвращает          | Описание                                      |
|---------------------|---------------------|-----------------------------------------------|
| `break()`           | `never`             | Прервать обработку, установить статус `true`  |
| `continue()`        | `never`             | Прервать обработку, установить статус `false` |
| `exit()`            | `never`             | Прервать обработку, статус не менять          |
| `getChatId()`       | `int\|null`         | Идентификатор чата события                    |
| `getTimestamp()`    | `DateTimeImmutable` | Время события                                 |
| `getTimestampRaw()` | `non-negative-int`  | Время события (Unix-время в миллисекундах)    |
| `getUser()`         | `User\|null`        | Пользователь события                          |
| `getUserId()`       | `int\|null`         | Идентификатор пользователя события            |
| `handle($handler)`  | `bool`              | Обработать событие заданным обработчиком      |
| `markAsHandled()`   | `void`              | Отметить событие как обработанное             |
| `markAsUnhandled()` | `void`              | Отметить событие как не обработанное          |
| `requireChatId()`   | `int`               | Идентификатор чата события                    |
| `requireUser()`     | `User`              | Пользователь события                          |
| `requireUserId()`   | `int`               | Идентификатор пользователя события            |

Если у события нет чата, `requireChatId()` выбрасывает `ChatIdMissingException`. Если у события нет пользователя,
`requireUser()` и `requireUserId()` выбрасывают `UserMissingException`.

Методы `getChatId()`, `getUser()` и `getUserId()` объявлены абстрактными: конкретные события уточняют
их тип возврата — в таблицах ниже он указан для каждого события.

**Свойства:**

| Свойство                  | Тип                     | Описание                                       |
|---------------------------|-------------------------|------------------------------------------------|
| `$update`                 | `Update`                | Объект обновления                              |
| `$apiClient`              | `MaxApiClient`          | API-клиент                                     |
| `$userData`               | `ArrayObject`           | Массив для хранения произвольных данных        |
| `$isHandled`              | `bool\|null`            | Статус обработки в рамках текущего обработчика |
| `$handledIn`              | `HandlerListType\|null` | Список, в котором событие было обработано      |
| `$currentHandlerListType` | `HandlerListType\|null` | Текущий обрабатываемый список                  |

### SendMessageToChatTrait (трейд отправки в чат)

Предоставляет методы:

| Метод                                                      | Возвращает          | Описание                                                                                     |
|------------------------------------------------------------|---------------------|----------------------------------------------------------------------------------------------|
| `sendActionToChat($action)`                                | `void`              | Отправить действие бота («набор текста», «отправка фото», отметку о прочтении) в чат события |
| `sendMessageToChat($message, $disableLinkPreview = false)` | `SendMessageResult` | Отправить сообщение в чат события                                                            |

Действие отображается в диалогах и групповых чатах.
Для каналов сервер принимает запрос, но участникам действие не показывается.

**Используют:** `BotAddedToChatEvent`, `BotAdminPermissionsChangedEvent`, `BotStartedEvent`, `ChatTitleChangedEvent`,
`DialogClearedEvent`, `DialogMutedEvent`, `DialogUnmutedEvent`, `MessageCallbackEvent`, `MessageCreatedEvent`,
`MessageEditedEvent`, `MessageRemovedEvent`, `ScheduledMessageCreatedEvent`, `ScheduledMessageEditedEvent`,
`ScheduledMessageFailedEvent`, `ScheduledMessageRemovedEvent`, `UserAddedToChatEvent`, `UserRemovedFromChatEvent`.

Этих методов нет у событий, после которых бот писать уже не может (`BotStoppedEvent`, `BotRemovedFromChatEvent`,
`DialogRemovedEvent`), у событий комментариев (`CommentCreatedEvent`, `CommentEditedEvent`, `CommentRemovedEvent`)
и у `UnknownEvent`.

### SendMessageToUserTrait (трейд отправки в диалог)

Предоставляет один метод:

| Метод                                                      | Возвращает          | Описание                                     |
|------------------------------------------------------------|---------------------|----------------------------------------------|
| `sendMessageToUser($message, $disableLinkPreview = false)` | `SendMessageResult` | Отправить сообщение в диалог с пользователем |

Если у события нет пользователя, метод выбросит `UserMissingException`.

**Используют:** `BotAddedToChatEvent`, `BotAdminPermissionsChangedEvent`, `BotRemovedFromChatEvent`, `BotStartedEvent`,
`ChatTitleChangedEvent`, `CommentCreatedEvent`, `CommentEditedEvent`, `CommentRemovedEvent`, `DialogClearedEvent`,
`DialogMutedEvent`, `DialogUnmutedEvent`, `MessageCallbackEvent`, `MessageCreatedEvent`, `MessageEditedEvent`,
`MessageRemovedEvent`, `ScheduledMessageFailedEvent`, `ScheduledMessageRemovedEvent`, `UserAddedToChatEvent`,
`UserRemovedFromChatEvent`.

### MessageEventTrait (трейд сообщения)

Этот трейд используют события, связанные с сообщениями.
Предоставляет методы:

| Метод                                                                             | Возвращает                | Описание                                                                      |
|-----------------------------------------------------------------------------------|---------------------------|-------------------------------------------------------------------------------|
| `deleteMessage()`                                                                 | `void`                    | Удалить сообщение                                                             |
| `editMessage($messageBody)`                                                       | `void`                    | Отредактировать опубликованный пост                                           |
| `forwardToChat($chatId)`                                                          | `SendMessageResult`       | Переслать сообщение в указанный чат                                           |
| `forwardToUser($userId)`                                                          | `SendMessageResult`       | Переслать сообщение в диалог с пользователем                                  |
| `getChatId()`                                                                     | `int`                     | Идентификатор диалога, чата или канала, куда отправили сообщение              |
| `getContactAttachment()`                                                          | `ContactAttachment\|null` | Первое вложение с контактом                                                   |
| `getMessage()`                                                                    | `Message`                 | Объект сообщения                                                              |
| `getUser()`                                                                       | `User\|null`              | Отправитель сообщения                                                         |
| `getUserId()`                                                                     | `int\|null`               | Идентификатор отправителя сообщения                                           |
| `isChannel()`                                                                     | `bool`                    | `true`, если сообщение из канала                                              |
| `isChat()`                                                                        | `bool`                    | `true`, если сообщение из группы                                              |
| `isContact()`                                                                     | `bool`                    | `true`, если среди вложений есть контакт                                      |
| `isDialog()`                                                                      | `bool`                    | `true`, если сообщение из диалога                                             |
| `isSelfContact()`                                                                 | `bool`                    | `true`, если контакт содержит номер, привязанный к профилю отправителя в МАКС |
| `isUnsupported()`                                                                 | `bool`                    | `true`, если тип чата сообщения неизвестен                                    |
| `reply($message, $asReply = false, $disableLinkPreview = false)`                  | `SendMessageResult`       | Ответить в чате сообщения                                                     |
| `replyToUser($message, $forwardOrigMessage = false, $disableLinkPreview = false)` | `SendMessageResult`       | Ответить пользователю в диалоге                                               |
| `requireUser()`                                                                   | `User`                    | Отправитель сообщения                                                         |
| `requireUserId()`                                                                 | `int`                     | Идентификатор отправителя сообщения                                           |

Если отправитель сообщения неизвестен, `requireUser()` и `requireUserId()` выбрасывают `SenderUnknownException`.

Дополнительно включает `SendMessageToChatTrait` и `SendMessageToUserTrait` — их методы `sendMessageToChat()`,
`sendActionToChat()` и `sendMessageToUser()` доступны во всех событиях, использующих этот трейд.

**Используют:** `MessageCallbackEvent`, `MessageCreatedEvent`, `MessageEditedEvent`.

#### Работа с контактами

Методы `getContactAttachment()` и `isContact()` проверяют вложения сообщения из `getMessage()`.
Для `MessageCallbackEvent` это сообщение с нажатой кнопкой, а `isSelfContact()` всегда возвращает `false`.

Для обработки новых и отредактированных сообщений с контактом вы можете использовать `#[OnContact]`.
Для обработки новых сообщений с подтверждённым контактом отправителя вы можете использовать `#[OnSelfContact]`.

В обработчиках `MessageCreatedEvent` и `MessageEditedEvent` вы можете подтвердить контакт отправителя с помощью
`$event->isSelfContact()`. Если `isContact()` или `isSelfContact()` возвращает `true`,
`getContactAttachment()` вернёт объект контакта.

- [Пример обработки контакта](Examples/ProcessingEvents.md#обработка-контакта-от-пользователя)
- [Пример обработки собственного контакта](Examples/ProcessingEvents.md#обработка-собственного-контакта-пользователя)
- [Пример получения номеров телефона](DataValidation.md#контакт-в-сообщении)

### CommentEventTrait (трейд комментария)

Этот трейд используют события, связанные с комментариями к постам в каналах.
Предоставляет методы:

| Метод                               | Возвращает          | Описание                                                     |
|-------------------------------------|---------------------|--------------------------------------------------------------|
| `deleteComment()`                   | `void`              | Удалить комментарий                                          |
| `editComment($comment)`             | `void`              | Редактировать комментарий                                    |
| `getChatId()`                       | `int`               | Идентификатор канала, в котором оставили комментарий         |
| `getComment()`                      | `CommentMessage`    | Объект комментария                                           |
| `getPostId()`                       | `non-empty-string`  | Идентификатор поста, к которому оставили комментарий         |
| `getUser()`                         | `User\|null`        | Отправитель комментария                                      |
| `getUserId()`                       | `int\|null`         | Идентификатор отправителя комментария                        |
| `isChannel()`                       | `bool`              | `true`, если комментарий опубликован от имени канала         |
| `isChat()`                          | `bool`              | `true`, если комментарий опубликован пользователем или ботом |
| `reply($comment, $asReply = false)` | `SendCommentResult` | Ответить комментарием к тому же посту                        |
| `replyToUser($message)`             | `SendMessageResult` | Ответить автору комментария в диалоге                        |
| `requireUser()`                     | `User`              | Отправитель комментария                                      |
| `requireUserId()`                   | `int`               | Идентификатор отправителя комментария                        |

Если комментарий опубликован от имени канала, `getUser()` возвращает `null`. Если отправитель неизвестен,
`requireUser()` и `requireUserId()` выбрасывают `SenderUnknownException`.

Дополнительно включает `SendMessageToUserTrait` — его метод `sendMessageToUser()` доступен во всех
событиях, использующих этот трейд.

**Используют:** `CommentCreatedEvent`, `CommentEditedEvent`.

### MessageCreatedEvent

| Метод               | Возвращает       | Описание                                           |
|---------------------|------------------|----------------------------------------------------|
| `getMessage()`      | `CreatedMessage` | Отправленное сообщение или опубликованный пост     |
| `getScheduledMid()` | `string\|null`   | Исходный идентификатор отложенного сообщения       |
| `getUserLocale()`   | `string\|null`   | Язык пользователя (IETF BCP 47), только в диалогах |

**Трейды:** `MessageEventTrait` (включает `SendMessageToChatTrait` и `SendMessageToUserTrait`)

### MessageEditedEvent

| Метод          | Возвращает | Описание                    |
|----------------|------------|-----------------------------|
| `getMessage()` | `Message`  | Отредактированное сообщение |

**Трейды:** `MessageEventTrait` (включает `SendMessageToChatTrait` и `SendMessageToUserTrait`)

### MessageRemovedEvent

| Метод            | Возвращает         | Описание                                         |
|------------------|--------------------|--------------------------------------------------|
| `getChatId()`    | `int`              | Идентификатор чата, где сообщение было удалено   |
| `getMessageId()` | `non-empty-string` | Идентификатор удалённого сообщения               |
| `getUser()`      | `null`             | Всегда `null`                                    |
| `getUserId()`    | `int`              | Идентификатор пользователя, удалившего сообщение |

**Трейды:** `SendMessageToChatTrait`, `SendMessageToUserTrait`

### ScheduledMessageEventTrait (трейд отложенного поста)

Этот трейд используют события создания и редактирования отложенных постов в каналах.
Предоставляет методы:

| Метод                                | Возвращает                | Описание                                            |
|--------------------------------------|---------------------------|-----------------------------------------------------|
| `deleteScheduledMessage()`           | `void`                    | Отменить запланированную отправку поста             |
| `editScheduledMessage($messageBody)` | `ScheduledMessage`        | Отредактировать отложенный пост                     |
| `getChatId()`                        | `int`                     | Идентификатор канала                                |
| `getContactAttachment()`             | `ContactAttachment\|null` | Первое вложение с контактом                         |
| `getMessage()`                       | `ScheduledMessage`        | Созданный или изменённый отложенный пост            |
| `getScheduledAt()`                   | `DateTimeImmutable`       | Запланированное время отправки                      |
| `getScheduledAtRaw()`                | `non-negative-int`        | Запланированное время отправки в миллисекундах Unix |
| `getUser()`                          | `User\|null`              | Отправитель поста                                   |
| `getUserId()`                        | `int\|null`               | Идентификатор отправителя поста                     |
| `isChannel()`                        | `bool`                    | `true`, если получатель — канал                     |
| `isChat()`                           | `bool`                    | `true`, если получатель — групповой чат             |
| `isContact()`                        | `bool`                    | `true`, если среди вложений есть контакт            |
| `isDialog()`                         | `bool`                    | `true`, если получатель — диалог                    |
| `isUnsupported()`                    | `bool`                    | `true`, если тип получателя неизвестен              |
| `rescheduleMessage($scheduledAt)`    | `ScheduledMessage`        | Изменить запланированное время отправки             |

Дополнительно включает `SendMessageToChatTrait` — его методы `sendMessageToChat()` и `sendActionToChat()` доступны
во всех событиях, использующих этот трейд.

**Используют:** `ScheduledMessageCreatedEvent`, `ScheduledMessageEditedEvent`.

### ScheduledMessageCreatedEvent

Создан отложенный пост в канале.

**Трейды:** `ScheduledMessageEventTrait` (включает `SendMessageToChatTrait`)

### ScheduledMessageEditedEvent

Изменён отложенный пост в канале.

**Трейды:** `ScheduledMessageEventTrait` (включает `SendMessageToChatTrait`)

### ScheduledMessageFailedEvent

| Метод            | Возвращает                            | Описание                                                                    |
|------------------|---------------------------------------|-----------------------------------------------------------------------------|
| `getChatId()`    | `int`                                 | Идентификатор чата или канала, куда не удалось отправить сообщение или пост |
| `getMessageId()` | `non-empty-string`                    | Идентификатор сообщения или поста, который не удалось отправить             |
| `getReason()`    | `ScheduledMessageFailureReason\|null` | Причина ошибки, если код передан и известен                                 |
| `getReasonRaw()` | `int<-128, 127>\|null`                | Исходный числовой код причины                                               |
| `getUser()`      | `null`                                | Всегда `null`                                                               |
| `getUserId()`    | `int`                                 | Идентификатор автора сообщения или поста                                    |

**Трейды:** `SendMessageToChatTrait`, `SendMessageToUserTrait`

### ScheduledMessageRemovedEvent

| Метод            | Возвращает         | Описание                                                      |
|------------------|--------------------|---------------------------------------------------------------|
| `getChatId()`    | `int`              | Идентификатор чата или канала, где удалено сообщение или пост |
| `getMessageId()` | `non-empty-string` | Идентификатор удалённого отложенного сообщения или поста      |
| `getUser()`      | `null`             | Всегда `null`                                                 |
| `getUserId()`    | `int`              | Идентификатор пользователя, удалившего сообщение или пост     |

**Трейды:** `SendMessageToChatTrait`, `SendMessageToUserTrait`

### CommentCreatedEvent

| Метод          | Возвращает       | Описание                    |
|----------------|------------------|-----------------------------|
| `getComment()` | `CommentMessage` | Новый созданный комментарий |

**Трейды:** `CommentEventTrait` (включает `SendMessageToUserTrait`)

### CommentEditedEvent

| Метод          | Возвращает       | Описание                      |
|----------------|------------------|-------------------------------|
| `getComment()` | `CommentMessage` | Отредактированный комментарий |

**Трейды:** `CommentEventTrait` (включает `SendMessageToUserTrait`)

### CommentRemovedEvent

| Метод             | Возвращает               | Описание                                           |
|-------------------|--------------------------|----------------------------------------------------|
| `getChatId()`     | `int`                    | Идентификатор чата, где комментарий был удалён     |
| `getMessageId()`  | `non-empty-string`       | Идентификатор удалённого комментария               |
| `getPostId()`     | `non-empty-string\|null` | Идентификатор поста в канале                       |
| `getUser()`       | `null`                   | Всегда `null`                                      |
| `getUserId()`     | `int\|null`              | Идентификатор пользователя, удалившего комментарий |
| `reply($comment)` | `SendCommentResult`      | Ответить комментарием к тому же посту              |

**Трейды:** `SendMessageToUserTrait`

Поле `user_id` может отсутствовать, если комментарий был написан от имени канала. Если поле отсутствует,
`getUserId()` возвращает `null`, а `sendMessageToUser()` выбрасывает `UserMissingException`.

Если ID поста не передан, `getPostId()` возвращает `null`, а `reply()` выбрасывает `PostIdMissingException`
до отправки запроса к API.

### MessageCallbackEvent

| Метод                                                                             | Возвращает          | Описание                                     |
|-----------------------------------------------------------------------------------|---------------------|----------------------------------------------|
| `answer($message, $disableLinkPreview = false)`                                   | `void`              | Ответить на callback с обновлением сообщения |
| `deleteMessage()`                                                                 | `void`              | Удалить сообщение                            |
| `forwardToChat($chatId)`                                                          | `SendMessageResult` | Переслать сообщение в указанный чат          |
| `forwardToUser($userId)`                                                          | `SendMessageResult` | Переслать сообщение в диалог с пользователем |
| `getCallback()`                                                                   | `Callback`          | Данные нажатия callback-кнопки               |
| `getChatId()`                                                                     | `int`               | Идентификатор чата                           |
| `getMessage()`                                                                    | `Message`           | Сообщение с нажатой кнопкой                  |
| `getUser()`                                                                       | `User`              | Пользователь, нажавший кнопку                |
| `getUserId()`                                                                     | `int`               | Идентификатор пользователя, нажавшего кнопку |
| `getUserLocale()`                                                                 | `string\|null`      | Язык пользователя (IETF BCP 47)              |
| `isChannel()`                                                                     | `bool`              | `true`, если сообщение из канала             |
| `isChat()`                                                                        | `bool`              | `true`, если сообщение из группы             |
| `isDialog()`                                                                      | `bool`              | `true`, если сообщение из диалога            |
| `isSelfContact()`                                                                 | `false`             | Всегда возвращает `false`                    |
| `reply($message, $asReply = false, $disableLinkPreview = false)`                  | `SendMessageResult` | Ответить в чате сообщения                    |
| `replyToUser($message, $forwardOrigMessage = false, $disableLinkPreview = false)` | `SendMessageResult` | Ответить пользователю в диалоге              |

**Трейды:** `MessageEventTrait` (включает `SendMessageToChatTrait` и `SendMessageToUserTrait`)

### BotStartedEvent

| Метод             | Возвращает               | Описание                              |
|-------------------|--------------------------|---------------------------------------|
| `getChatId()`     | `int`                    | Идентификатор диалога                 |
| `getPayload()`    | `non-empty-string\|null` | Данные из дип-линка (до 128 символов) |
| `getUser()`       | `User`                   | Пользователь, запустивший бота        |
| `getUserId()`     | `int`                    | Идентификатор пользователя            |
| `getUserLocale()` | `string\|null`           | Язык пользователя (IETF BCP 47)       |

**Трейды:** `SendMessageToChatTrait`, `SendMessageToUserTrait`

### BotStoppedEvent

| Метод             | Возвращает     | Описание                                       |
|-------------------|----------------|------------------------------------------------|
| `getChatId()`     | `int`          | Идентификатор диалога                          |
| `getUser()`       | `User`         | Пользователь, остановивший бота                |
| `getUserId()`     | `int`          | Идентификатор пользователя, остановившего бота |
| `getUserLocale()` | `string\|null` | Язык пользователя (IETF BCP 47)                |

### BotAddedToChatEvent

| Метод         | Возвращает   | Описание                                           |
|---------------|--------------|----------------------------------------------------|
| `getChatId()` | `int`        | Идентификатор чата или канала, куда добавили бота  |
| `getUser()`   | `User\|null` | Пользователь, добавивший бота в чат                |
| `getUserId()` | `int\|null`  | Идентификатор пользователя, добавившего бота в чат |
| `isChannel()` | `bool`       | `true`, если бота добавили в канал                 |

Для каналов `getUser()` и `getUserId()` возвращают `null`.

**Трейды:** `SendMessageToChatTrait`, `SendMessageToUserTrait`

### BotRemovedFromChatEvent

| Метод         | Возвращает   | Описание                                            |
|---------------|--------------|-----------------------------------------------------|
| `getChatId()` | `int`        | Идентификатор чата или канала, откуда удалили бота  |
| `getUser()`   | `User\|null` | Пользователь, удаливший бота из чата                |
| `getUserId()` | `int\|null`  | Идентификатор пользователя, удалившего бота из чата |
| `isChannel()` | `bool`       | `true`, если бота удалили из канала                 |

Для каналов `getUser()` и `getUserId()` возвращают `null`.

**Трейды:** `SendMessageToUserTrait`

### BotAdminPermissionsChangedEvent

| Метод                 | Возвращает                        | Описание                                                        |
|-----------------------|-----------------------------------|-----------------------------------------------------------------|
| `getBotId()`          | `int`                             | Идентификатор бота, чьи права администратора были изменены      |
| `getChatId()`         | `int`                             | Идентификатор группового чата или канала, где произошло событие |
| `getPermissions()`    | `list<ChatAdminPermission>\|null` | Права администратора                                            |
| `getPermissionsRaw()` | `list<string>\|null`              | Права администратора в виде строк                               |
| `getUser()`           | `null`                            | Всегда `null`                                                   |
| `getUserId()`         | `int`                             | Идентификатор пользователя или бота, изменившего права          |
| `isAdmin()`           | `bool`                            | Является ли бот администратором чата или канала                 |
| `isChannel()`         | `bool`                            | `true`, если событие произошло в канале                         |

**Трейды:** `SendMessageToChatTrait`, `SendMessageToUserTrait`

### ChatTitleChangedEvent

| Метод         | Возвращает         | Описание                                         |
|---------------|--------------------|--------------------------------------------------|
| `getChatId()` | `int`              | Идентификатор чата                               |
| `getTitle()`  | `non-empty-string` | Новое название чата                              |
| `getUser()`   | `User`             | Пользователь, изменивший название                |
| `getUserId()` | `int`              | Идентификатор пользователя, изменившего название |

**Трейды:** `SendMessageToChatTrait`, `SendMessageToUserTrait`

### DialogClearedEvent

| Метод             | Возвращает     | Описание                                        |
|-------------------|----------------|-------------------------------------------------|
| `getChatId()`     | `int`          | Идентификатор чата                              |
| `getUser()`       | `User`         | Пользователь, очистивший историю                |
| `getUserId()`     | `int`          | Идентификатор пользователя, очистившего историю |
| `getUserLocale()` | `string\|null` | Язык пользователя (IETF BCP 47)                 |

**Трейды:** `SendMessageToChatTrait`, `SendMessageToUserTrait`

### DialogMutedEvent

| Метод                | Возвращает          | Описание                                                              |
|----------------------|---------------------|-----------------------------------------------------------------------|
| `getChatId()`        | `int`               | Идентификатор диалога, чата или канала                                |
| `getMutedUntil()`    | `DateTimeImmutable` | Время, до которого отключены уведомления                              |
| `getMutedUntilRaw()` | `non-negative-int`  | Время, до которого отключены уведомления (Unix-время в миллисекундах) |
| `getUser()`          | `User`              | Пользователь, отключивший уведомления                                 |
| `getUserId()`        | `int`               | Идентификатор пользователя, отключившего уведомления                  |
| `getUserLocale()`    | `string\|null`      | Язык пользователя (IETF BCP 47)                                       |

**Трейды:** `SendMessageToChatTrait`, `SendMessageToUserTrait`

### DialogUnmutedEvent

| Метод             | Возвращает     | Описание                                            |
|-------------------|----------------|-----------------------------------------------------|
| `getChatId()`     | `int`          | Идентификатор диалога, чата или канала              |
| `getUser()`       | `User`         | Пользователь, включивший уведомления                |
| `getUserId()`     | `int`          | Идентификатор пользователя, включившего уведомления |
| `getUserLocale()` | `string\|null` | Язык пользователя (IETF BCP 47)                     |

**Трейды:** `SendMessageToChatTrait`, `SendMessageToUserTrait`

### DialogRemovedEvent

| Метод             | Возвращает     | Описание                                   |
|-------------------|----------------|--------------------------------------------|
| `getChatId()`     | `int`          | Идентификатор чата                         |
| `getUser()`       | `User`         | Пользователь, удаливший чат                |
| `getUserId()`     | `int`          | Идентификатор пользователя, удалившего чат |
| `getUserLocale()` | `string\|null` | Язык пользователя (IETF BCP 47)            |

### UserAddedToChatEvent

| Метод            | Возвращает  | Описание                                       |
|------------------|-------------|------------------------------------------------|
| `getChatId()`    | `int`       | Идентификатор чата                             |
| `getInviterId()` | `int\|null` | Идентификатор пригласившего пользователя       |
| `getUser()`      | `User`      | Пользователь, добавленный в чат                |
| `getUserId()`    | `int`       | Идентификатор пользователя, добавленного в чат |
| `isChannel()`    | `bool`      | `true`, если пользователя добавили в канал     |

Если пользователь вступил в чат по ссылке, `getInviterId()` возвращает `null`.

**Трейды:** `SendMessageToChatTrait`, `SendMessageToUserTrait`

### UserRemovedFromChatEvent

| Метод          | Возвращает  | Описание                                              |
|----------------|-------------|-------------------------------------------------------|
| `getAdminId()` | `int\|null` | Идентификатор администратора, удалившего пользователя |
| `getChatId()`  | `int`       | Идентификатор чата                                    |
| `getUser()`    | `User`      | Пользователь, удалённый из чата                       |
| `getUserId()`  | `int`       | Идентификатор пользователя, удалённого из чата        |
| `isChannel()`  | `bool`      | `true`, если пользователь удалён из канала            |

Если пользователь покинул чат сам, `getAdminId()` возвращает `null`.

**Трейды:** `SendMessageToChatTrait`, `SendMessageToUserTrait`

### UnknownEvent

Событие неизвестного типа. Дополнительных методов нет, а `getChatId()`, `getUser()` и `getUserId()`
всегда возвращают `null`.

## Вспомогательные данные события

Каждое событие имеет публичное свойство `$userData` — массив произвольных данных, который вы можете использовать для
передачи информации между обработчиками.

```php
$bot->onPrepare(function (BaseEvent $event): void {
    // Сохраняем время получения события
    $event->userData['receivedAt'] = time();
});

$bot->on(UpdateType::MessageCreated, function (MessageCreatedEvent $event): void {
    // Получаем данные, сохранённые в onPrepare
    $receivedAt = $event->userData['receivedAt'] ?? null;
});
```

Данные из `$userData` сохраняются на протяжении всей цепочки обработки одного события.
