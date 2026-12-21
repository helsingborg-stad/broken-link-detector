<?php

declare(strict_types=1);

namespace BrokenLinkDetector\Config;

// Subprocess-only stand-in for the hard-coded feature flags.
class Feature
{
    private function __construct(private string $feature) {}

    public static function factory(string $feature): self
    {
        return new self($feature);
    }

    public function isEnabled(?int $version = null): bool
    {
        return $this->feature !== 'frontend_styles' && ($version === null || $version === 1);
    }
}
