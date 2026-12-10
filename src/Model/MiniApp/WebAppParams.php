<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Model\MiniApp;

/**
 * Параметры платформы МАКС из фрагмента URL мини-приложения.
 *
 * @link https://dev.max.ru/docs/webapps/validation/
 * @link https://dev.max.ru/docs/webapps/bridge/
 */
final class WebAppParams extends BaseMiniAppModel
{
    /**
     * @var array{
     *     _parsedWebAppData: array<string>,
     *     WebAppData: string,
     *     WebAppDeviceName?: string,
     *     WebAppPlatform?: string,
     *     WebAppVersion?: string
     * }
     * @psalm-suppress PropertyNotSetInConstructor, NonInvariantDocblockPropertyType
     */
    protected readonly array $data;

    public function __construct(
        array $data,
        private ?InitData $webAppData = null,
    ) {
        parent::__construct($data);
    }

    /**
     * @return InitData Проверенные данные запуска из `WebAppData`.
     */
    public function getWebAppData(): InitData
    {
        return $this->webAppData ??= new InitData($this->data['_parsedWebAppData']);
    }

    /**
     * @return string|null Имя устройства, если оно передано во фрагменте URL.
     */
    public function getWebAppDeviceName(): ?string
    {
        return $this->data['WebAppDeviceName'] ?? null;
    }

    /**
     * @return string|null Платформа клиента МАКС, если она передана во фрагменте URL.
     */
    public function getWebAppPlatform(): ?string
    {
        return $this->data['WebAppPlatform'] ?? null;
    }

    /**
     * @return string|null Версия клиента МАКС, если она передана во фрагменте URL.
     */
    public function getWebAppVersion(): ?string
    {
        return $this->data['WebAppVersion'] ?? null;
    }
}
