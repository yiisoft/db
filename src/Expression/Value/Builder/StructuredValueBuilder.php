<?php

declare(strict_types=1);

namespace Yiisoft\Db\Expression\Value\Builder;

use Yiisoft\Db\Expression\Value\Param;
use Yiisoft\Db\Constant\DataType;
use Yiisoft\Db\Expression\Value\StructuredValue;
use Yiisoft\Db\Query\QueryInterface;
use Yiisoft\Db\Schema\Data\JsonLazyArray;
use Yiisoft\Db\Schema\Data\LazyArray;
use Yiisoft\Db\Schema\Data\LazyArrayInterface;
use Yiisoft\Db\Schema\Data\StructuredLazyArray;

use function array_values;
use function json_encode;

use const JSON_THROW_ON_ERROR;

/**
 * Default expression builder for {@see StructuredValue}. Builds an expression as a JSON.
 */
final class StructuredValueBuilder extends AbstractStructuredValueBuilder
{
    protected function buildStringValue(string $value, StructuredValue $expression, array &$params): string
    {
        $param = new Param($value, DataType::STRING);

        return $this->queryBuilder->bindParam($param, $params); // @phpstan-ignore argument.type
    }

    protected function buildSubquery(QueryInterface $query, StructuredValue $expression, array &$params): string
    {
        [$sql, $params] = $this->queryBuilder->build($query, $params); // @phpstan-ignore argument.type

        return "($sql)";
    }

    protected function buildValue(array|object $value, StructuredValue $expression, array &$params): string
    {
        $value = $this->prepareValues($value, $expression);
        $param = new Param(json_encode(array_values($value), JSON_THROW_ON_ERROR), DataType::STRING);

        return $this->queryBuilder->bindParam($param, $params); // @phpstan-ignore argument.type
    }

    protected function getLazyArrayValue(LazyArrayInterface $value): array|string
    {
        return match ($value::class) {
            LazyArray::class, JsonLazyArray::class, StructuredLazyArray::class => $value->getRawValue(),
            default => $value->getValue(),
        };
    }
}
