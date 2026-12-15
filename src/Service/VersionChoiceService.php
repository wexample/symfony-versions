<?php

namespace Wexample\SymfonyVersions\Service;

use Doctrine\Persistence\ObjectRepository;
use Symfony\Component\Uid\Uuid;
use Wexample\SymfonyVersions\Interface\VersionedEntityInterface;
use Wexample\SymfonyVersions\Interface\VersionedRepositoryInterface;

/**
 * What points at something kept in versions from elsewhere — a scenario a
 * pipeline's step runs, the strategy a deployment trades —: a lineage, then
 * one of its versions, or the last published one as it stands each time it
 * is read (`latest`). A draft is never taken on its own: it is picked, or
 * it is not run.
 */
readonly class VersionChoiceService
{
    /** The last published version of the lineage, read each time. */
    public const string LATEST = 'latest';

    /**
     * The versions of a lineage, `latest` first: each by its number and
     * whether it is published, the last first. No lineage: `latest` alone.
     *
     * @return array<string, string> Its id, by what is read of it.
     */
    public function versionChoices(ObjectRepository&VersionedRepositoryInterface $repository, ?string $lineage): array
    {
        $choices = ['Latest published' => self::LATEST];

        if (! $lineage || ! Uuid::isValid($lineage)) {
            return $choices;
        }

        foreach ($repository->findVersionsOfLineage(Uuid::fromString($lineage)) as $version) {
            $choices[sprintf('v%s · %s', $version->getTwoLevelVersionString(), $version->isPublished() ? 'published' : 'draft')] = (string) $version->getId();
        }

        return $choices;
    }

    /**
     * The version a lineage and a version name stand for, as what runs it
     * takes it: the version picked, else (`latest`) the last published —
     * none when none is. A draft is taken when picked, never on its own.
     */
    public function resolve(ObjectRepository&VersionedRepositoryInterface $repository, ?string $lineage, ?string $version): ?VersionedEntityInterface
    {
        if (! $lineage || ! Uuid::isValid($lineage)) {
            return null;
        }

        if ($version && self::LATEST !== $version && Uuid::isValid($version)) {
            $found = $repository->find($version);

            if ($found instanceof VersionedEntityInterface && (string) $found->getLineage() === $lineage) {
                return $found;
            }
        }

        return $repository->findLatestOfLineage(Uuid::fromString($lineage), publishedOnly: true);
    }

    /**
     * The versions of a lineage as a field's source answers them, `latest`
     * first (versionChoices).
     *
     * @return list<array{value: string, label: string}>
     */
    public function versionOptions(ObjectRepository&VersionedRepositoryInterface $repository, ?string $lineage): array
    {
        $options = [];

        foreach ($this->versionChoices($repository, $lineage) as $label => $value) {
            $options[] = ['value' => (string) $value, 'label' => (string) $label];
        }

        return $options;
    }

    /** The last version of a lineage, whatever its state: what opening it shows. */
    public function lastOf(ObjectRepository&VersionedRepositoryInterface $repository, ?string $lineage): ?VersionedEntityInterface
    {
        return $lineage && Uuid::isValid($lineage) ? $repository->findLatestOfLineage(Uuid::fromString($lineage)) : null;
    }

    /**
     * The version to keep beside a lineage: the one given when it is one of
     * that lineage's, `latest` else — a version kept from the lineage picked
     * before is not this one's.
     */
    public function versionWithin(ObjectRepository&VersionedRepositoryInterface $repository, ?string $version, string $lineage): string
    {
        if (! $version || self::LATEST === $version || ! Uuid::isValid($version)) {
            return self::LATEST;
        }

        $found = $repository->find($version);

        return $found instanceof VersionedEntityInterface && (string) $found->getLineage() === $lineage ? $version : self::LATEST;
    }
}
