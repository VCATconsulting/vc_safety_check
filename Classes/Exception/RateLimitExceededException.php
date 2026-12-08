<?php

declare(strict_types=1);

namespace Vcat\Vcsafetycheck\Exception;

/**
 * Thrown when the safety check API answers with HTTP 429 (rate limit exceeded).
 */
final class RateLimitExceededException extends \RuntimeException {}
