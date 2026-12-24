# История изменений

Патч-релизы могут менять публичные методы SDK, если это необходимо для адаптации к уже изменившемуся контракту API MAX.
Если потребителям SDK нужно изменить свой код, это указывается в записи о выпуске.

## 1.3.0

- В `MaxApiClient` добавлены методы `sendScheduledMessage()`, `sendScheduledMessageToChat()`,
  `sendScheduledMessageToUser()`, `getScheduledMessageById()`, `getScheduledMessages()`, `editScheduledMessage()`
  и `deleteScheduledMessage()`.
- Добавлен класс `CreatedMessage`. `MessageCreatedUpdate::getMessage()` теперь возвращает `CreatedMessage`.
- Добавлены модели `NewScheduledMessageBody`, `ScheduledMessage`, `ScheduledMessageList` и `SendScheduledMessageResult`.
- Добавлены модели обновлений `ScheduledMessageCreatedUpdate`, `ScheduledMessageEditedUpdate`,
  `ScheduledMessageFailedUpdate` и `ScheduledMessageRemovedUpdate`.
- Добавлены события `ScheduledMessageCreatedEvent`, `ScheduledMessageEditedEvent`, `ScheduledMessageFailedEvent`
  и `ScheduledMessageRemovedEvent`.
- В `MaxBot` добавлены методы `onScheduledMessageCreated()`, `onScheduledMessageEdited()`,
  `onScheduledMessageFailed()` и `onScheduledMessageRemoved()`.
- Добавлены атрибуты `#[OnScheduledMessageCreated]`, `#[OnScheduledMessageEdited]`, `#[OnScheduledMessageFailed]`
  и `#[OnScheduledMessageRemoved]`.
- Добавлен класс поддержки `MessageIdParser`.
- В `MaxApiConfig` добавлена поддержка фабрик HTTP-клиентов.
- Поле `user_id` в `CommentRemovedUpdate` стало необязательным. Методы `CommentRemovedUpdate::getUserId()` и
  `CommentRemovedEvent::getUserId()` теперь возвращают `?int`.
- Поле `message` в модели `Error` стало необязательным. Метод `Error::getMessage()` теперь возвращает `?string`.
- Добавлен метод `Chat::getReactionsSettings()` для получения настроек реакций в чате или канале.
- Добавлен метод `MessageCreatedEvent::getScheduledMid()` для получения идентификатора отложенного сообщения.
- Добавлены методы `MessageCreatedEvent::editMessage()` и `MessageEditedEvent::editMessage()` для постов,
  `MessageCallbackEvent::editMessage()` — для сообщения или поста с нажатой кнопкой.
- Параметр `$notification` метода `CallbackAnswer::setNotification()` должен быть непустой строкой.

## 1.2.1

- Поле `user` в `BotRemovedFromChatUpdate` стало необязательным. Метод `getUser()` в модели и событии
  `BotRemovedFromChatEvent` теперь возвращает `?User`, а `getUserId()` в событии возвращает `?int`.
- Сняты пометки об устаревании с `BotAddedToChatUpdate::getUser()`, `BotAddedToChatEvent::getUser()`
  и `BotAddedToChatEvent::getUserId()`.
- В `BotAddedToChatEvent` восстановлен метод `sendMessageToUser()`.
- Обновлена документация по обработке событий `BotAddedToChatEvent` и `BotRemovedFromChatEvent`.
- Добавлены рекомендации по фоновой загрузке и отправке больших вложений с повторами при `attachment.not.ready`.

## 1.2.0

- Добавлен интерфейс `MaxMessenger\Bot\Contract\BotConfiguratorInterface` для настройки бота кодом.
  `MaxBot::registerHandlers()` передаёт бота в `configure()` объекта, реализующего этот интерфейс.
- Добавлен публичный метод `MaxBot::registerHandlersByAttributes()` для явной регистрации обработчиков по атрибутам.
- Добавлены атрибуты `#[OnContact]` для новых и отредактированных сообщений с прикреплённым контактом
  и `#[OnSelfContact]` для новых сообщений с подтверждённым собственным контактом отправителя.
- Добавлен атрибут `#[RegisterAfter]` для задания порядка регистрации методов обработчиков одного объекта.
- Методы `getContactAttachment()`, `isContact()` и `isSelfContact()` перенесены из класса `MessageCreatedEvent`
  в трейт `MessageEventTrait`.
- `getContactAttachment()` теперь находит контакт в сообщениях с несколькими вложениями.
- В `ContactAttachmentPayload::getPhones()` добавлен параметр `full` для сохранения форматирования и добавочных
  частей номера. По умолчанию метод берёт часть значения `TEL` до первой точки с запятой и убирает форматирование.
- Добавлен `MaxSignValidator` для проверки подписей без создания API-клиента.
- Добавлен метод `MaxApiClient::getSignValidator()`.
- Метод `MaxApiClient::validateContactAttachmentHash()` помечен как устаревший. Используйте
  `MaxApiClient::getSignValidator()` и `MaxSignValidator::validateContactAttachmentHash()`.
- Исправлена обработка отсутствующего токена при проверке контакта с `hash` и `vcf_info`.
  `MessageCreatedEvent::isSelfContact()` теперь выбрасывает `AccessTokenException`.
- Ошибочно убранное поле `user` в `BotRemovedFromChatUpdate` снова обязательное. С `getUser()` модели и события,
  а также с `getUserId()` события сняты пометки об устаревании. Эти методы возвращают `User` и `int` соответственно.
- В `BotRemovedFromChatEvent` восстановлен метод `sendMessageToUser()`.

## 1.1.2

- В связи с тем, что с 10.12.2026 МАКС перестанет передавать поле `user` в событиях `bot_added` и `bot_removed`,
  методы `getUser()` соответствующих моделей и событий, а также `getUserId()` событий помечены как устаревшие.
- **Несовместимое изменение:** из `BotAddedToChatEvent` и `BotRemovedFromChatEvent` удалён метод `sendMessageToUser()`.
- Уточнена документация об отображении списка команд бота и причинах ответа HTTP 403.

## 1.1.1

- В `composer.json` объявлена обязательная зависимость `ext-filter`, уже используемая пакетом.
- Исправлены ошибки статического анализа в Psalm 7.21.1.

## 1.1.0

- Фильтр `MaxBot::setUpdateFilter()` может вернуть `Update` для замены исходного обновления перед обработкой.
  `true` допускает исходное обновление, `Update` заменяет его, `false` отклоняет.
- Поле `user` в `BotAddedToChatUpdate` и `BotRemovedFromChatUpdate` стало необязательным.
  Методы `getUser()` моделей и событий, а также `getUserId()` событий возвращают `null`, если пользователь не передан.
- Уточнено описание `User::getUsername()`: никнейм возвращается только для ботов.
- Версия схемы API обновлена с `0.0.33` до `0.0.34`.
- Добавлен `BaseResponseModel::newFromJson()` для создания моделей ответа из JSON.
- При сериализации PHP модели ответов сохраняют только исходные данные `$data` и восстанавливают их при десериализации.
- Добавлена проверка типов обязательных полей обновления через `Update::validateData()`.
- Методы `MaxBot::validateRequestHeaders()` и `MaxBot::validateRequestBody()` стали публичными
  для самостоятельной проверки Webhook-запросов.
- Добавлены константы `MaxBot` для имён заголовков и ключей `$_SERVER`.
- Исправлено чтение тела Webhook-запроса: строка `"0"` больше не считается пустой.
- Незначительные улучшения валидации и обработки Webhook-запросов.
- Ужесточена проверка версии схемы API, идентификаторов сообщений и токенов видео:
  значения с завершающим переводом строки больше не допускаются.
- `RawModel::offsetSet()` выбрасывает `RequiredArgumentException`, если ключ не указан,
  в том числе при записи через `$model[]`. Уточнены типы ключей доступа к моделям запросов и ответов.
- Расширены модульные тесты моделей и проверок Webhook-запросов.
- Обновлены настройки Psalm и PHP CS Fixer, удалены избыточные PHPDoc-аннотации и подавления ошибок анализа.
- Уточнена документация по обработке обновлений: терминология, проверки Webhook-запросов и описания методов.
  Добавлены примеры сохранения и восстановления обновлений в JSON и формате сериализации PHP.
- Описания консольных утилит собраны в разделе инструментов, примеры запуска адаптированы для установки через Composer.
- Исправлены ссылки на официальную документацию API.

## 1.0.0

Крупное обновление всего пакета: переработаны HTTP-клиенты, контракты, модели и валидация,
добавлены обработчики на основе атрибутов. Расширено покрытие тестами, добавлена CI-проверка.

Для перехода с `0.x` на `1.0` см. [руководство по миграции](docs/MigrationTo1.0.md).
