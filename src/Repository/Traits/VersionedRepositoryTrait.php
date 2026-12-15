<?php

namespace Wexample\SymfonyVersions\Repository\Traits;

use Doctrine\ORM\QueryBuilder;
use Symfony\Component\Uid\Uuid;
use Wexample\SymfonyVersions\Interface\VersionedEntityInterface;

/**
 * The versions of an entity kept in versions (VersionedEntityInterface), as
 * its repository finds them: by lineage, the latest first. The repository
 * says so (`implements VersionedRepositoryInterface`).
 */
trait VersionedRepositoryTrait
{
    /**
     * The condition keeping, of each lineage, its last version alone — the
     * highest major, then the highest minor —, on the alias given.
     */
    public static function buildLatestOfLineageCondition(string $entityClass, string $alias): string
    {
        return 'NOT EXISTS (SELECT newer.id FROM '.$entityClass.' newer'
            .' WHERE newer.lineage = '.$alias.'.lineage'
            .' AND (newer.versionMajor > '.$alias.'.versionMajor'
            .' OR (newer.versionMajor = '.$alias.'.versionMajor AND newer.versionMinor > '.$alias.'.versionMinor)))';
    }

    /**
     * The last version of a lineage: the highest major, then the highest
     * minor; among the published ones only, on demand.
     */
    public function findLatestOfLineage(Uuid $lineage, bool $publishedOnly = false): ?VersionedEntityInterface
    {
        $builder = $this->createQueryBuilder('version')
            ->where('version.lineage = :lineage')
            ->setParameter('lineage', $lineage, 'uuid')
            ->orderBy('version.versionMajor', 'DESC')
            ->addOrderBy('version.versionMinor', 'DESC')
            ->setMaxResults(1);

        if ($publishedOnly) {
            $builder->andWhere('version.datePublished IS NOT NULL');
        }

        return $builder->getQuery()->getOneOrNullResult();
    }

    /**
     * Every version of a lineage, the latest first.
     *
     * @return list<VersionedEntityInterface>
     */
    public function findVersionsOfLineage(Uuid $lineage): array
    {
        return $this->findBy(['lineage' => $lineage], ['versionMajor' => 'DESC', 'versionMinor' => 'DESC']);
    }

    /** Of each lineage, its last version alone: added to a query on `$alias`. */
    public function onlyLatestOfLineage(QueryBuilder $builder, string $alias): QueryBuilder
    {
        return $builder->andWhere(self::buildLatestOfLineageCondition($this->getEntityName(), $alias));
    }
}
