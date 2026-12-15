<?php

namespace Wexample\SymfonyVersions\Entity\Traits;

use Doctrine\ORM\Mapping\Column;

trait HasVersionMajorTrait
{
    #[Column(type: 'integer', options: ['default' => 0])]
    protected int $versionMajor = 0;

    public function setVersionMajor(int $version): self
    {
        $this->versionMajor = $version;

        return $this;
    }

    public function getVersionMajor(): int
    {
        return $this->versionMajor;
    }

    public function incrementMajor(): static
    {
        $this->versionMajor++;

        return $this;
    }
}
