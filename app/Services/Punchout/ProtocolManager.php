<?php

namespace App\Services\Punchout;

use App\Services\Punchout\Contracts\PunchoutDriver;
use App\Services\Punchout\Drivers\CxmlDriver;
use App\Services\Punchout\Drivers\OciDriver;
use App\Services\Punchout\Drivers\PeppolDriver;
use InvalidArgumentException;

/**
 * Resolves the {@see PunchoutDriver} for a protocol key. Register a new driver
 * here (and nowhere else) to support another protocol.
 */
class ProtocolManager
{
    /** @var array<string,PunchoutDriver> */
    private array $drivers = [];

    public function __construct(OciDriver $oci, PeppolDriver $peppol, CxmlDriver $cxml)
    {
        foreach ([$oci, $peppol, $cxml] as $driver) {
            $this->drivers[$driver->protocol()] = $driver;
        }
    }

    public function driver(string $protocol): PunchoutDriver
    {
        return $this->drivers[$protocol]
            ?? throw new InvalidArgumentException("Unknown punch-out protocol [{$protocol}].");
    }

    public function supports(string $protocol): bool
    {
        return isset($this->drivers[$protocol]);
    }

    /** @return list<string> */
    public function protocols(): array
    {
        return array_keys($this->drivers);
    }
}
