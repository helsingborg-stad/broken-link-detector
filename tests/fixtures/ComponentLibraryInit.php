<?php

declare(strict_types=1);

namespace ComponentLibrary;

// Component Library is optional; the tests decide when it becomes available.
class Init
{
    public function getEngine()
    {
        throw new \LogicException('Stub only.');
    }
}
