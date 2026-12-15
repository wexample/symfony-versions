<?php

namespace Wexample\SymfonyVersions\Entity\Traits;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\ManyToOne;
use Symfony\Component\Uid\Uuid;

/**
 * What an entity kept in versions holds (VersionedEntityInterface): its
 * lineage, its number, the version it was made from, when it was published,
 * whether it is put away. The entity indexes its `lineage` column, and calls
 * `startLineage()` from its constructor.
 */
trait VersionedEntityTrait
{
    // Its version within its lineage: the major one raised by hand, the minor
    // one by each new version.
    use HasTwoLevelVersionTrait;

    /**
     * What every version shares: the id of the first one. A new version is a
     * copy of the whole entity, with ids of its own, so that what was made
     * from a version stays on it.
     */
    #[Column(type: 'uuid')]
    private Uuid $lineage;

    /** The version this one was made from, within its lineage. */
    #[ManyToOne(targetEntity: self::class)]
    #[JoinColumn(name: 'previous_version_id', nullable: true, onDelete: 'SET NULL')]
    private ?self $previousVersion = null;

    /** Set once the version is published: from then on it is no longer changed. */
    #[Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $datePublished = null;

    /**
     * Put away: out of the lists, kept with what was made from it. Said of
     * one version, read for its lineage.
     */
    #[Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $archived = false;

    /** A new entity starts its own lineage, in version 1.0. */
    protected function startLineage(): void
    {
        $this->lineage = $this->getId();
        $this->setVersionParts(1, 0);
    }

    public function getLineage(): Uuid
    {
        return $this->lineage;
    }

    public function setLineage(Uuid $lineage): static
    {
        $this->lineage = $lineage;

        return $this;
    }

    public function getPreviousVersion(): ?self
    {
        return $this->previousVersion;
    }

    public function setPreviousVersion(?self $previousVersion): static
    {
        $this->previousVersion = $previousVersion;

        return $this;
    }

    public function getDatePublished(): ?DateTimeImmutable
    {
        return $this->datePublished;
    }

    public function setDatePublished(?DateTimeImmutable $datePublished): static
    {
        $this->datePublished = $datePublished;

        return $this;
    }

    public function isPublished(): bool
    {
        return null !== $this->datePublished;
    }

    public function isArchived(): bool
    {
        return $this->archived;
    }

    public function setArchived(bool $archived): static
    {
        $this->archived = $archived;

        return $this;
    }
}
