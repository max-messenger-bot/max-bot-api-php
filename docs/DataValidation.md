# Валидация данных

`MaxSignValidator` проверяет подписи данных запуска мини-приложения, номера телефона из MAX Bridge
и прикреплённых контактов.

В примерах `$validator` — валидатор, полученный от API-клиента с настроенным токеном бота.

```php
$validator = $apiClient->getSignValidator();
```

Если токен отсутствует, `getSignValidator()` выбрасывает `AccessTokenException`.

Если API-клиент вам не нужен, вы можете создать валидатор напрямую.

```php
use MaxMessenger\Bot\Support\MaxSignValidator;

$validator = new MaxSignValidator($accessToken);
```

Пустой токен также приводит к `AccessTokenException`. Ошибки проверки данных наследуются от
`MaxMessenger\Bot\Exception\MaxSignValidator\MaxSignValidatorException`.

## Данные запуска мини-приложения

На сервере вы можете передать в `validateAppData()` исходную строку `window.WebApp.initData`, полученную от клиентской
части мини-приложения. Метод проверяет подпись и возраст данных и при успешной проверке возвращает `InitData`.

```php
use MaxMessenger\Bot\Exception\MaxSignValidator\MaxSignValidatorException;

try {
    $initData = $validator->validateAppData($rawInitData);
} catch (MaxSignValidatorException) {
    http_response_code(401);
    return;
}

$userId = $initData->getUser()->getId();
$chatId = $initData->getChat()?->getId();
```

По умолчанию допустимый возраст данных составляет 3600 секунд. Вы можете изменить его через `maxAge`.
Валидатор также проверяет наличие обязательных полей и типы значений, включая поля пользователя и переданного чата.
Параметр `validateData: false` отключает проверку полей модели. Подпись и возраст данных проверяются в любом случае.

| Исключение                 | Условие                                                                               |
|----------------------------|---------------------------------------------------------------------------------------|
| `DataExpiredException`     | Формат `auth_date` неверен либо истёк срок действия данных.                           |
| `EmptyDataException`       | Строка данных запуска пуста.                                                          |
| `InvalidDataException`     | Формат параметров неверен, ключи повторяются либо отсутствует `auth_date` или `hash`. |
| `InvalidHashException`     | Подпись не совпала с вычисленной.                                                     |
| `ModelValidationException` | Проверка полей включена и данные не соответствуют модели `InitData`.                  |

[Документация МАКС о валидации данных запуска](https://dev.max.ru/docs/webapps/validation/)

## Данные запуска из URL

Если клиентская часть передала полный URL запуска, например значение `window.location.href`, вы можете использовать
`validateAppDataFromUrl()`. Метод извлекает `WebAppData` из фрагмента после `#` и проверяет его по тем же правилам.
При успешной проверке метод возвращает `WebAppParams`. Если `WebAppData` отсутствует или пуст, метод выбрасывает
`EmptyDataException`. Повторяющиеся параметры во фрагменте приводят к `InvalidDataException`.

```php
use MaxMessenger\Bot\Exception\MaxSignValidator\MaxSignValidatorException;

try {
    $params = $validator->validateAppDataFromUrl($launchUrl, maxAge: 600);
} catch (MaxSignValidatorException) {
    http_response_code(401);
    return;
}

$userId = $params->getWebAppData()->getUser()->getId();
$platform = $params->getWebAppPlatform();
$version = $params->getWebAppVersion();
$deviceName = $params->getWebAppDeviceName();
```

`getWebAppData()` возвращает `InitData`. Сведения о платформе, версии клиента и устройстве могут отсутствовать.
Подпись `WebAppData` относится только к данным запуска, поэтому сведения о клиенте стоит использовать как справочные.

## Номер телефона из MAX Bridge

Для проверки номера из `window.WebApp.requestContact()` серверу нужны строки `phone`, `authDate` и `hash` из ответа
MAX Bridge, а также ID пользователя из проверенной модели `InitData`. `authDate` передаётся в миллисекундах,
а `maxAge` задаётся в секундах и по умолчанию равен 3600.

В примере `$contact` — массив с тремя строковыми полями из ответа MAX Bridge. `$initData` получен после успешного
вызова `validateAppData()`.

```php
use MaxMessenger\Bot\Exception\MaxSignValidator\MaxSignValidatorException;

try {
    $validator->validatePhoneNumber(
        phone: $contact['phone'],
        authDate: $contact['authDate'],
        userId: $initData->getUser()->getId(),
        hash: $contact['hash'],
    );
} catch (MaxSignValidatorException) {
    http_response_code(400);
    return;
}

$verifiedPhone = $contact['phone'];
```

При несовпадении подписи метод выбрасывает `InvalidHashException`, а при неверном
формате `authDate` или истёкшем сроке действия подписи — `DataExpiredException`.

[Документация MAX Bridge о запросе номера телефона](https://dev.max.ru/docs/webapps/bridge/)

## Контакт в сообщении

В обработчиках `MessageCreatedEvent` и `MessageEditedEvent` вы можете использовать `isSelfContact()`. Метод проверяет
подпись прикреплённого контакта и возвращает `true`, если пользователь поделился номером, привязанным к его профилю
в МАКС. После успешной проверки номера можно получить через `getContactAttachment()`.

В `MessageCallbackEvent` метод `isSelfContact()` всегда возвращает `false`, даже если в сообщении с нажатой кнопкой
есть контакт с действительной подписью.

```php
if (!$event->isSelfContact()) {
    return;
}

$payload = $event->getContactAttachment()->getPayload();
$phones = $payload->getPhones();
```

Чтобы получить номера с исходным форматированием и добавочными частями, вы можете передать `full: true`.
Например, для значения `TEL:+1 (202) 555-0100;ext=123` метод вернёт `['+1 (202) 555-0100;ext=123']`.

```php
$fullPhones = $payload->getPhones(full: true);
```

Если у вас есть исходные поля `vcf_info` и `hash`, вы можете проверить подпись напрямую через
`MaxSignValidator::validateContactAttachmentHash()`. При пустом поле метод выбрасывает `EmptyDataException`,
при несовпадении подписи — `InvalidHashException`.

[Документация МАКС о кнопке `request_contact`](https://dev.max.ru/docs-api/use-cases/sending-messages/keyboard/)
