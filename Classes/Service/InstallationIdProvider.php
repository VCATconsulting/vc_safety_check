<?php

declare(strict_types=1);

namespace Vcat\Vcsafetycheck\Service;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Site\SiteFinder;

/**
 * Provides an anonymous, random ID per TYPO3 installation, sent along with
 * every API call so requests can be counted (rate limit) per installation.
 *
 * The ID is stored in sys_registry together with a fingerprint of the
 * environment (project path, database connection, site base hosts). If an
 * installation is copied (DB dump + files to staging/local), the fingerprint
 * no longer matches and a fresh ID is generated for the copy.
 *
 * Only the random ID leaves the system — the fingerprint is stored locally as
 * a hash and is never transmitted.
 */
final class InstallationIdProvider
{
    private const REGISTRY_KEY = 'installationId';

    private ?string $installationId = null;

    public function __construct(
        private readonly Registry $registry,
        private readonly SiteFinder $siteFinder,
    ) {}

    public function getInstallationId(): string
    {
        if ($this->installationId !== null) {
            return $this->installationId;
        }

        $fingerprint = $this->buildFingerprint();
        $stored = $this->registry->get(SafetyCheckService::REGISTRY_NAMESPACE, self::REGISTRY_KEY);

        if (
            is_array($stored)
            && is_string($stored['id'] ?? null)
            && $stored['id'] !== ''
            && ($stored['fingerprint'] ?? null) === $fingerprint
        ) {
            return $this->installationId = $stored['id'];
        }

        $id = $this->generateId();
        $this->registry->set(SafetyCheckService::REGISTRY_NAMESPACE, self::REGISTRY_KEY, [
            'id' => $id,
            'fingerprint' => $fingerprint,
            'created' => time(),
        ]);

        return $this->installationId = $id;
    }

    /**
     * Forces a new ID on the next call, e.g. for a "reset" button or CLI command.
     */
    public function reset(): void
    {
        $this->registry->remove(SafetyCheckService::REGISTRY_NAMESPACE, self::REGISTRY_KEY);
        $this->installationId = null;
    }

    private function generateId(): string
    {
        // RFC 4122 version 4 UUID
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * Characteristics that usually differ between a production system and a
     * copy of it, but stay stable during normal operation.
     */
    private function buildFingerprint(): string
    {
        $db = $GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default'] ?? [];

        $siteHosts = [];
        try {
            foreach ($this->siteFinder->getAllSites() as $site) {
                $siteHosts[] = $site->getBase()->getHost();
            }
        } catch (\Throwable) {
            // Site configuration unavailable — fingerprint falls back to the other parts
        }
        $siteHosts = array_values(array_unique(array_filter($siteHosts)));
        sort($siteHosts);

        return hash('sha256', json_encode([
            Environment::getProjectPath(),
            (string)($db['host'] ?? ''),
            (string)($db['port'] ?? ''),
            (string)($db['dbname'] ?? ''),
            $siteHosts,
        ], JSON_THROW_ON_ERROR));
    }
}
