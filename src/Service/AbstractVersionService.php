<?php

namespace Wexample\SymfonyVersions\Service;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use ReflectionClass;
use RuntimeException;
use Symfony\Component\Uid\Uuid;
use Wexample\Helpers\Helper\TextHelper;
use Wexample\SymfonyEntityTransfer\Dto\File\AbstractImportRootDto;
use Wexample\SymfonyEntityTransfer\Service\AbstractImportExportCollectionService;
use Wexample\SymfonyEntityTransfer\Service\ImportExportServiceLocator;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyVersions\Interface\VersionedEntityInterface;
use Wexample\SymfonyVersions\Interface\VersionedRepositoryInterface;

/**
 * The versions of an entity kept in versions (VersionedEntityInterface).
 * Each one is a whole copy with ids of its own, so that what was made from a
 * version — a session, a position — stays on it; they share a lineage. A
 * new version is a copy of an existing one — its export imported back
 * (symfony-entity-transfer) —, numbered after the latest of the lineage:
 * the minor raised by default, the major on demand. The copied entity is
 * usually the lineage's own, but may be any other.
 *
 * What differs from an entity to another is the subclass's to say: its
 * class (`getEntityClass()`), the field its title is in, where a copy
 * brought in is placed (`placeInto()`), what a version given to another
 * lineage takes from it (`adoptLineage()`), what is turned off once one is
 * brought in (`broughtIn()`) or put away (`putAway()`). The rest is here.
 */
abstract class AbstractVersionService
{
    public function __construct(
        protected readonly AbstractImportExportCollectionService $importService,
        protected readonly ImportExportServiceLocator $transferServices,
        protected readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** @return class-string<AbstractEntity&VersionedEntityInterface> */
    abstract protected function getEntityClass(): string;

    /** The field of the export its title is in: what a copy is renamed by. */
    protected function getTitleField(): string
    {
        return 'title';
    }

    /**
     * The export of a version, as a file holds it — `{ entity, type, data }`,
     * symfony-entity-transfer's —: what `createNextVersion()` and
     * `importVersion()` read back, what is downloaded and brought elsewhere.
     */
    public function export(VersionedEntityInterface $entity): array
    {
        return [
            'entity' => $this->getEntityName(),
            'type' => AbstractImportRootDto::TYPE_SINGLE,
            'data' => $this->transferServices->getService($entity)->export($entity),
        ];
    }

    /**
     * A new version copied from the source, numbered after the latest version
     * of the lineage: the source's own, or the lineage of `$into` — the copy
     * then takes what the lineage's latest version belongs to
     * (`adoptLineage()`).
     */
    public function createNextVersion(
        VersionedEntityInterface $source,
        bool $major = false,
        ?VersionedEntityInterface $into = null,
        ?string $title = null,
        bool $publish = false,
    ): VersionedEntityInterface {
        $lineage = ($into ?? $source)->getLineage();
        [$versionMajor, $versionMinor] = $this->nextVersionParts($lineage, $major);
        $root = $this->export($source);

        if ($into) {
            $root = $this->adoptLineage($root, $this->findLatestOfLineage($lineage));
        }

        if (null !== $title) {
            $root['data'][$this->getTitleField()] = $title;
        }

        return $this->importVersion(
            root: $root,
            lineage: $lineage,
            versionMajor: $versionMajor,
            versionMinor: $versionMinor,
            previousVersion: $into ? null : $source,
            publish: $publish,
        );
    }

    /**
     * A copy of the source that starts a lineage of its own, in version 1.0:
     * made from another rather than a version of it.
     */
    public function createCopy(VersionedEntityInterface $source, ?string $title = null): VersionedEntityInterface
    {
        $root = $this->export($source);

        if (null !== $title) {
            $root['data'][$this->getTitleField()] = $title;
        }

        $entity = $this->importRoot($root);
        $this->entityManager->flush();

        return $entity;
    }

    /**
     * An entity brought from an export — a file downloaded here or
     * elsewhere —: a lineage of its own in version 1.0, a draft, placed as
     * `$context` says (`placeInto()`: a project, an owner), what runs it on
     * its own turned off (`broughtIn()`).
     *
     * @throws RuntimeException when the export holds no such entity
     */
    public function importAsNew(array $root, array $context = []): VersionedEntityInterface
    {
        if ($this->getEntityName() !== ($root['entity'] ?? null) || ! is_array($root['data'] ?? null)) {
            throw new RuntimeException(sprintf('The file is no %s export.', $this->getEntityName()));
        }

        $entity = $this->importRoot($this->placeInto($root, $context))->setDatePublished(null);
        $this->broughtIn($entity);
        $this->entityManager->flush();

        return $entity;
    }

    /**
     * A version imported from an export, in the given lineage and number. Its
     * previous version is the given one, or else the latest of the lineage.
     */
    public function importVersion(
        array $root,
        Uuid $lineage,
        int $versionMajor,
        int $versionMinor,
        ?VersionedEntityInterface $previousVersion = null,
        bool $publish = false,
    ): VersionedEntityInterface {
        if ($this->findVersion($lineage, $versionMajor, $versionMinor)) {
            throw new RuntimeException(sprintf('The version %d.%d of the lineage %s exists already.', $versionMajor, $versionMinor, $lineage));
        }

        $previousVersion ??= $this->findLatestOfLineage($lineage);
        $entity = $this->importRoot($root);

        $entity
            ->setLineage($lineage)
            ->setVersionParts($versionMajor, $versionMinor)
            ->setDatePublished($publish ? new DateTimeImmutable() : null);
        $entity->setPreviousVersion($previousVersion);
        $this->entityManager->flush();

        return $entity;
    }

    /** Frozen from now on: changing it is making the next version. */
    public function publish(VersionedEntityInterface $entity): void
    {
        if (! $entity->isPublished()) {
            $entity->setDatePublished(new DateTimeImmutable());
            $this->entityManager->flush();
        }
    }

    /**
     * Put away with its lineage — or taken back. Put away, what runs it on
     * its own is turned off (`putAway()`): taken back, it is turned on again
     * by hand.
     */
    public function toggleArchived(VersionedEntityInterface $entity): void
    {
        $entity->setArchived(! $entity->isArchived());

        if ($entity->isArchived()) {
            $this->putAway($entity);
        }

        $this->entityManager->flush();
    }

    public function findVersion(Uuid $lineage, int $versionMajor, int $versionMinor): ?VersionedEntityInterface
    {
        return $this->entityManager->getRepository($this->getEntityClass())->findOneBy([
            'lineage' => $lineage,
            'versionMajor' => $versionMajor,
            'versionMinor' => $versionMinor,
        ]);
    }

    public function findLatestOfLineage(Uuid $lineage, bool $publishedOnly = false): ?VersionedEntityInterface
    {
        /** @var VersionedRepositoryInterface $repository */
        $repository = $this->entityManager->getRepository($this->getEntityClass());

        return $repository->findLatestOfLineage($lineage, $publishedOnly);
    }

    /**
     * After the latest version of the lineage: its minor raised, or its major
     * raised and the minor back to 0.
     *
     * @return array{int, int}
     */
    public function nextVersionParts(Uuid $lineage, bool $major = false): array
    {
        $latest = $this->findLatestOfLineage($lineage);

        if (! $latest) {
            return [1, 0];
        }

        return $major
            ? [$latest->getVersionMajor() + 1, 0]
            : [$latest->getVersionMajor(), $latest->getVersionMinor() + 1];
    }

    /** As an export names it (`entity`): the class's short name, in snake case. */
    public function getEntityName(): string
    {
        return TextHelper::toSnake((new ReflectionClass($this->getEntityClass()))->getShortName());
    }

    /**
     * The export made a version of another lineage: given what that
     * lineage's latest version belongs to — nothing, by default.
     */
    protected function adoptLineage(array $root, VersionedEntityInterface $latest): array
    {
        return $root;
    }

    /** The export brought in, placed as `$context` says — as it is, by default. */
    protected function placeInto(array $root, array $context): array
    {
        return $root;
    }

    /** What an entity brought in from elsewhere turns off: nothing, by default. */
    protected function broughtIn(VersionedEntityInterface $entity): void
    {
    }

    /** What an entity put away turns off: nothing, by default. */
    protected function putAway(VersionedEntityInterface $entity): void
    {
    }

    private function importRoot(array $root): VersionedEntityInterface
    {
        $class = $this->getEntityClass();

        foreach ($this->importService->importData($root) as $entity) {
            if ($entity instanceof $class) {
                return $entity;
            }
        }

        throw new RuntimeException(sprintf('The export holds no %s to import.', $this->getEntityName()));
    }
}
