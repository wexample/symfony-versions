<?php

namespace Wexample\SymfonyVersions\Interface;

use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;

/**
 * An entity kept in versions (VersionedEntityTrait): each version a whole
 * copy with ids of its own, sharing a lineage, numbered major.minor, a draft
 * until published — frozen from then on —, put away with its lineage when
 * archived. What AbstractVersionService works on, whatever the entity.
 */
interface VersionedEntityInterface
{
    public function getId(): ?Uuid;

    public function getLineage(): Uuid;

    public function setLineage(Uuid $lineage): static;

    public function getVersionMajor(): int;

    public function getVersionMinor(): int;

    public function setVersionParts(int $major, int $minor): static;

    public function getTwoLevelVersionString(): string;

    /**
     * The version it was made from; set with `setPreviousVersion()`, typed
     * by each entity as itself.
     */
    public function getPreviousVersion(): ?AbstractEntity;

    public function getDatePublished(): ?DateTimeImmutable;

    public function setDatePublished(?DateTimeImmutable $datePublished): static;

    public function isPublished(): bool;

    public function isArchived(): bool;

    public function setArchived(bool $archived): static;
}
