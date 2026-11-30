<?php

declare(strict_types=1);

namespace Medas\PdoStorage\Queries\Selector\StoreQueryBuilder;

use Medas\Core\Attributes\Service;
use Medas\EntityManager\MetaDataManager;
use Medas\EntityManager\Selector\{
    Exceptions\UnhandledRelationType,
    Relations\Join,
    Relations\LeftJoin,
    Relations\Relation,
    Relations\RightJoin
};
use Medas\PdoStorage\Database;
use Medas\StorageManager\StorageManager;

#[Service]
readonly class RelationsProcessor
{
    public function __construct(
        private MetaDataManager $metaDataManager,
        private StorageManager  $storageManager,
    )
    {
    }

    /**
     * Makes the joined stores known before the joins are written, for the output values: they come first in the query
     *
     * @param Relation[] $relations
     */
    public function registerStores(Job $job, array $relations): void
    {
        foreach ($relations as $relation) {
            if ($relation instanceof Join) {
                $this->register($job, $relation, $this->targetStore($job, $relation));
            }
        }
    }

    /** @param Relation[] $relations */
    public function process(Job $job, array $relations): void
    {
        foreach ($relations as $relation) {
            if ($relation instanceof Join) {
                $targetStore = $this->targetStore($job, $relation);
                $joinedName = $this->register($job, $relation, $targetStore);

                $job->query .= $this->joinKeyword($relation)
                    . $targetStore
                    . ($joinedName === $targetStore ? '' : ' as ' . $joinedName)
                    . ' on ('
                    . $job->stores[$job->mainEntity]
                    . '.'
                    . $job->driverHandler->quote($job->database, $relation->sourceProperty)
                    . ' = '
                    . $joinedName
                    . '.'
                    . $job->driverHandler->quote($job->database, $relation->targetProperty)
                    . ')';
            }
            else {
                throw new UnhandledRelationType($relation);
            }
        }
    }

    private function targetStore(Job $job, Join $relation): string
    {
        $targetEntity = $this->metaDataManager->get($relation->targetEntity)->entity;

        /** @var Database $database */
        $database = $this->storageManager->byName($targetEntity->storage);

        return $job->driverHandler->quote($database, $targetEntity->store);
    }

    // The name the joined store goes by in the query: its alias if it has one, otherwise its own name
    private function register(Job $job, Join $relation, string $targetStore): string
    {
        if ($relation->alias === null) {
            $job->stores[$relation->targetEntity] = $targetStore;

            return $targetStore;
        }

        $quotedAlias = $job->driverHandler->quote($job->database, $relation->alias);
        $job->joinAliases[$relation->alias] = $quotedAlias;

        return $quotedAlias;
    }

    // A subclass of Join must not fall back to the inner join: it would silently drop rows the caller asked to keep
    private function joinKeyword(Join $relation): string
    {
        return match ($relation::class) {
            Join::class => ' join ',
            LeftJoin::class => ' left join ',
            RightJoin::class => ' right join ',
            default => throw new UnhandledRelationType($relation),
        };
    }
}
