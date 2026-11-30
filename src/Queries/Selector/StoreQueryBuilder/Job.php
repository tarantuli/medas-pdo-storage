<?php

declare(strict_types=1);

namespace Medas\PdoStorage\Queries\Selector\StoreQueryBuilder;

use Medas\PdoStorage\{Database, Drivers\DriverHandler};

class Job
{
    public string $query = '';
    public array $stores = [];
    public array $outputValues = [];
    public array $foundArguments = [];
    public array $argumentOccurrences = [];
    public array $argumentLikeWrappers = [];
    public array $foundConstants = [];
    public array $variableSizedParameters = [];
    public string|null $currentCalculation = null;
    public array $aliases = [];
    public array $propertyStores = [];

    // The quoted aliases of the joins that have one, by alias
    public array $joinAliases = [];

    // How many related-rows subqueries the query has so far, so that each gets an alias of its own
    public int $subqueryCount = 0;

    public function __construct(
        public Database        $database,
        public DriverHandler   $driverHandler,
        public readonly string $mainEntity,
    )
    {
    }

    public function storeForProperty(string|null $entity, string $propertyName, string|null $joinAlias = null): string
    {
        if ($joinAlias !== null) {
            return $this->joinAliases[$joinAlias];
        }

        if ($entity !== null && $entity !== $this->mainEntity) {
            return $this->stores[$entity];
        }

        return $this->propertyStores[$propertyName] ?? $this->stores[$this->mainEntity];
    }
}
