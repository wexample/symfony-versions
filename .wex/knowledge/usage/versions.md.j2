# Entities kept in versions

What an application freezes once it is right — a scenario, a pipeline, a trading strategy — and changes only by making the next version of it. Each version is a **whole copy**: the entity and everything it holds, rows with ids of their own, so that what was made from a version — a session, a position, a run — stays on it, and what reads a version reads the same entities as what edits the draft.

- a **lineage** ties the versions together: the id of the first one;
- each is numbered **major.minor** — `1.0`, `1.1`, `2.0` —: the minor raised by each new version, the major on demand;
- a **draft** until **published**: frozen from then on; changing it is making the next version;
- a lineage is **put away** (archived) rather than deleted: out of the lists, kept with what was made from it;
- a version **exports** to a file and **imports** back (symfony-entity-transfer): the next version is an export imported back, a copy starts a lineage of its own, a file downloaded elsewhere is brought in as a new lineage.

## The entity

```php
#[ORM\Entity(repositoryClass: StrategyRepository::class)]
#[ORM\Index(columns: ['lineage'])]
class Strategy extends AbstractEntity implements VersionedEntityInterface, ImportableEntityInterface
{
    use VersionedEntityTrait;

    public function __construct()
    {
        parent::__construct();
        $this->startLineage(); // its own lineage, version 1.0
    }
}
```

`VersionedEntityTrait` holds `lineage`, `versionMajor`/`versionMinor` (`HasTwoLevelVersionTrait`), `previousVersion` (the version it was made from), `datePublished`, `archived`. The entity and everything it holds are exportable: each has its import/export service (symfony-entity-transfer's `AbstractImportExportEntityService`), as for any file.

## The repository

```php
class StrategyRepository extends AbstractRepository implements VersionedRepositoryInterface
{
    use VersionedRepositoryTrait;
}
```

`findLatestOfLineage($lineage, publishedOnly: true)`, `findVersionsOfLineage($lineage)` (the latest first), `onlyLatestOfLineage($builder, $alias)` keeping one row per lineage in a list.

## The service

One per entity, extending `AbstractVersionService`:

```php
class StrategyVersionService extends AbstractVersionService
{
    public function __construct(
        StrategyImportExportCollectionService $importService,
        ImportExportServiceLocator $transferServices,
        EntityManagerInterface $entityManager,
    ) {
        parent::__construct($importService, $transferServices, $entityManager);
    }

    protected function getEntityClass(): string
    {
        return Strategy::class;
    }

    protected function getTitleField(): string
    {
        return 'name'; // `title` by default
    }
}
```

- `createNextVersion($source, major: false)`: the next version of the source's lineage, a draft, copied from it;
- `createCopy($source, title: …)`: a lineage of its own, version 1.0;
- `publish($entity)`: frozen; `toggleArchived($entity)`: put away, or taken back;
- `export($entity)`: the file — `{ entity, type, data }` —; `importAsNew($root, $context)`: a file brought in, a lineage of its own, a draft; `importVersion($root, $lineage, $major, $minor)`: a file brought in as a given version (what a release syncs);
- `findVersion()`, `findLatestOfLineage()`, `nextVersionParts()`.

What differs from an application to another are hooks: `placeInto($root, $context)` — where a file brought in goes (a project, an owner) —, `adoptLineage($root, $latest)` — what a version given to another lineage takes from it —, `broughtIn($entity)` and `putAway($entity)` — what runs it on its own turned off. Syrtis keeps its versions in projects, its exports in its own file format: its `AbstractVersionService` extends this one.

## Frozen

Nothing writes into a published version: what changes an entity, or anything it holds, asks first — `VersionHelper::assertEditable($entity)` refuses it (403). The draft is what the workshop changes.

## Pointing at a version

What runs a version from elsewhere — a pipeline's step running a scenario, a deployment trading a strategy — keeps a lineage and a version: the version picked, or `latest`, the last published one as it stands each time it is read. `VersionChoiceService::resolve($repository, $lineage, $version)` reads it; `versionChoices()`/`versionOptions()` list them for a field, `latest` first. A draft is never taken on its own: it is picked, or it is not run.

## The screens

symfony-versions-ds: a page controller extending `AbstractVersionController` routes the three actions on a version — `publishVersion()`, `nextVersion()` (`?major=1`), `archiveVersion()` —, each a form posted with the version's token (`checkVersionToken()`, `version_token_id(entity)` in twig), then back to the version (`redirectToVersion()`). `lineage_versions(entity)` lists the versions of its lineage for its page, the latest first.
