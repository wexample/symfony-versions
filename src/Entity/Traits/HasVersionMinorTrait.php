<?php

namespace Wexample\SymfonyVersions\Entity\Traits;

use Doctrine\ORM\Mapping\Column;

trait HasVersionMinorTrait
{
    #[Column(type: 'integer', options: ['default' => 0])]
    protected int $versionMinor = 0;

    public function setVersionMinor(int $version): self
    {
        $this->versionMinor = $version;

        return $this;
    }

    public function getVersionMinor(): int
    {
        return $this->versionMinor;
    }

    public function incrementMinor(): static
    {
        $this->versionMinor++;

        return $this;
    }
}
