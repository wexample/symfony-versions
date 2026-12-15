<?php

namespace Wexample\SymfonyVersions\Helper;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Wexample\SymfonyVersions\Interface\VersionedEntityInterface;

class VersionHelper
{
    /**
     * A published version is frozen — itself and everything it holds —: it
     * is no longer changed; changing it is making its next version. What
     * writes into one asks first.
     *
     * @throws AccessDeniedHttpException
     */
    public static function assertEditable(VersionedEntityInterface $entity): void
    {
        if ($entity->isPublished()) {
            throw new AccessDeniedHttpException(sprintf('Version %s is published: it is no longer changed.', $entity->getTwoLevelVersionString()));
        }
    }
}
