<?php

declare(strict_types=1);

namespace Vcat\Vcsafetycheck\Service;

use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Common base for all clients talking to the safety check API.
 */
abstract class ApiClient
{
    protected const USER_AGENT = 'VC Safety Check v1';
    protected const INSTALLATION_ID_HEADER = 'SafetyCheck-Installation-Id';

    public function __construct(
        protected readonly RequestFactory $requestFactory,
        protected readonly LoggerInterface $logger,
        private readonly InstallationIdProvider $installationIdProvider,
    ) {}

    /**
     * @param array<string, mixed> $options Guzzle options, merged recursively over defaultOptions()
     */
    protected function request(string $url, string $method = 'GET', array $options = []): ResponseInterface
    {
        return $this->requestFactory->request(
            $url,
            $method,
            array_replace_recursive($this->defaultOptions(), $options)
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultOptions(): array
    {
        return [
            'headers' => [
                'Accept' => 'application/json',
                'User-Agent' => static::USER_AGENT,
                static::INSTALLATION_ID_HEADER => $this->installationIdProvider->getInstallationId(),
            ],
            'timeout' => 30,
            'connect_timeout' => 5,
        ];
    }
}
