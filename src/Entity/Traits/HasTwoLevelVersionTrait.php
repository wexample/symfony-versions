<?php

namespace Wexample\SymfonyVersions\Entity\Traits;

use InvalidArgumentException;

/**
 * A version numbered major.minor: `1.0`, `1.1`, `2.0` — the major raised by
 * hand, the minor by each new version.
 */
trait HasTwoLevelVersionTrait
{
    use HasVersionMajorTrait;
    use HasVersionMinorTrait;

    public function getTwoLevelVersionString(): string
    {
        return sprintf(
            '%d.%d',
            $this->versionMajor,
            $this->versionMinor,
        );
    }

    /**
     * @throws InvalidArgumentException if the format is invalid
     */
    public function setTwoLevelVersion(string $version): static
    {
        $parts = explode('.', $version);
        if (count($parts) !== 2
            || ! ctype_digit($parts[0])
            || ! ctype_digit($parts[1])
        ) {
            throw new InvalidArgumentException(
                sprintf('Invalid version "%s", expected "X.Y" with X,Y integers.', $version)
            );
        }

        [$major, $minor] = array_map('intval', $parts);
        $this->versionMajor = $major;
        $this->versionMinor = $minor;

        return $this;
    }

    public function setVersionParts(
        int $major,
        int $minor
    ): static {
        $this->versionMajor = $major;
        $this->versionMinor = $minor;

        return $this;
    }

    /**
     * Override the incrementMajor method to reset minor version
     */
    public function incrementMajor(): static
    {
        $this->versionMajor++;
        $this->versionMinor = 0;

        return $this;
    }
}
