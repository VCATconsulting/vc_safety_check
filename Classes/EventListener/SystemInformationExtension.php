<?php

declare(strict_types=1);

namespace Vcat\Vcsafetycheck\EventListener;

use TYPO3\CMS\Backend\Backend\Event\SystemInformationToolbarCollectorEvent;
use TYPO3\CMS\Backend\Toolbar\InformationStatus;
use TYPO3\CMS\Core\Localization\LanguageService;
use Vcat\Vcsafetycheck\Domain\Model\Vulnerability;
use Vcat\Vcsafetycheck\Domain\Repository\VulnerabilityRepository;

/**
 * Adds the vulnerability counts (critical/high/medium/low) to the system-information-toolbar
 */
final class SystemInformationExtension
{
    private const LLL = 'LLL:EXT:vc_safety_check/Resources/Private/Language/locallang.xlf:';

    public function __construct(
        private readonly VulnerabilityRepository $repository,
    ) {}

    public function __invoke(SystemInformationToolbarCollectorEvent $event): void
    {
        $counts = $this->repository->countBySeverity();
        $total = array_sum($counts);
        $status = $this->statusFromVulnerabilitylevel($counts);
        $toolbar = $event->getToolbarItem();
        $languageService = $this->getLanguageService();

        $toolbar->addSystemInformation(
            $languageService->sL(self::LLL . 'systeminformation.title'),
            implode('/', [
                $counts[Vulnerability::SEVERITY_CRITICAL] ?? 0,
                $counts[Vulnerability::SEVERITY_HIGH] ?? 0,
                $counts[Vulnerability::SEVERITY_MEDIUM] ?? 0,
                $counts[Vulnerability::SEVERITY_LOW] ?? 0,
            ]),
            'vc_safety_check-widget',
            $status
        );

        if ($total > 0) {
            $toolbar->addSystemMessage(
                sprintf($languageService->sL(self::LLL . 'systeminformation.message'), $total),
                $status,
                $total
            );
        }
    }

    /**
     * Returns the Status for the System-message based on the highest severity found
     * in the list of vulnerabilities
     * critical and high lead to "danger"
     * medium to "warning"
     * everything else to "info"
     * and no vulnerabilities to "success"
     *
     * TYPO3 13+ expects the InformationStatus enum, TYPO3 12 the plain string value
     * (Enumeration\InformationStatus constants have the same values).
     *
     * @param array<string, int> $counts
     */
    private function statusFromVulnerabilitylevel(array $counts): InformationStatus|string
    {
        $value = match (true) {
            ($counts[Vulnerability::SEVERITY_CRITICAL] ?? 0) > 0,
            ($counts[Vulnerability::SEVERITY_HIGH] ?? 0) > 0 => 'danger',
            ($counts[Vulnerability::SEVERITY_MEDIUM] ?? 0) > 0 => 'warning',
            array_sum($counts) > 0 => 'info',
            default => 'success',
        };

        return enum_exists(InformationStatus::class) ? InformationStatus::from($value) : $value;
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
