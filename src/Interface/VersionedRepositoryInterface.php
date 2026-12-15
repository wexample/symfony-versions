<?php

namespace Wexample\SymfonyVersions\Interface;

use Symfony\Component\Uid\Uuid;

/**
 * The repository of an entity kept in versions, as VersionedRepositoryTrait
 * gives it: what VersionChoiceService reads, whatever the entity — beside
 * Doctrine's own `find()`.
 */
interface VersionedRepositoryInterface
{
    public function findLatestOfLineage(Uuid $lineage, bool $publishedOnly = false): ?VersionedEntityInterface;

    /**
     * @return list<VersionedEntityInterface>
     */
    public function findVersionsOfLineage(Uuid $lineage): array;
}
