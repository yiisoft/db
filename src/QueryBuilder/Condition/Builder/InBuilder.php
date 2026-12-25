<?php

declare(strict_types=1);

namespace Yiisoft\Db\QueryBuilder\Condition\Builder;

use ArrayAccess;
use Iterator;
use Traversable;
use InvalidArgumentException;
use Yiisoft\Db\Exception\NotSupportedException;
use Yiisoft\Db\Expression\ExpressionBuilderInterface;
use Yiisoft\Db\Expression\ExpressionInterface;
use Yiisoft\Db\QueryBuilder\Condition\In;
use Yiisoft\Db\QueryBuilder\Condition\NotIn;
use Yiisoft\Db\QueryBuilder\QueryBuilderInterface;
use Yiisoft\Db\Query\QueryInterface;

use function array_merge;
use function array_values;
use function count;
use function implode;
use function in_array;
use function is_array;
use function reset;
use function sprintf;
use function str_contains;

/**
 * Build an object of {@see In} or {@see NotIn} into SQL expressions.
 *
 * @implements ExpressionBuilderInterface<In|NotIn>
 * @phpstan-import-type ParamsType from \Yiisoft\Db\Connection\ConnectionInterface
 */
class InBuilder implements ExpressionBuilderInterface
{
    public function __construct(protected QueryBuilderInterface $queryBuilder) {}

    /**
     * Build SQL for {@see In} or {@see NotIn}.
     *
     * @param In|NotIn $expression
     *
     * @throws InvalidArgumentException
     * @throws NotSupportedException
     */
    public function build(ExpressionInterface $expression, array &$params = []): string
    {
        $column = $expression->column instanceof Traversable
            ? iterator_to_array($expression->column)
            : $expression->column;
        /** @var array<string|ExpressionInterface>|string|ExpressionInterface $column */
        $operator = match ($expression::class) {
            In::class => 'IN',
            NotIn::class => 'NOT IN',
        };
        $values = $expression->values;

        if ($column === []) {
            /** no columns to test against */
            return $operator === 'IN' ? '0=1' : '';
        }

        if ($column instanceof ExpressionInterface) {
            $column = $this->queryBuilder->buildExpression($column);
        }

        if ($values instanceof QueryInterface) {
            return $this->buildSubqueryInCondition($operator, $column, $values, $params); // @phpstan-ignore argument.type
        }

        if (is_array($column)) {
            if (count($column) > 1) {
                return $this->buildCompositeInCondition($operator, $column, $values, $params); // @phpstan-ignore argument.type
            }
            $column = reset($column);
            if ($column instanceof ExpressionInterface) {
                $column = $this->queryBuilder->buildExpression($column);
            }
        }

        $rawValues = is_array($values)
            ? $values
            : $this->getRawValuesFromTraversableObject($values);

        $nullCondition = null;
        $nullConditionOperator = null;
        if (in_array(null, $rawValues, true)) {
            $nullCondition = $this->getNullCondition($operator, $column);
            $nullConditionOperator = $operator === 'IN' ? 'OR' : 'AND';
        }

        $sqlValues = $this->buildValues($column, $values, $params); // @phpstan-ignore argument.type

        if (empty($sqlValues)) {
            return $nullCondition ?? ($operator === 'IN' ? '0=1' : '');
        }

        $column = $this->queryBuilder->getQuoter()->quoteColumnName($column);

        if (count($sqlValues) > 1) {
            $sql = "$column $operator (" . implode(', ', $sqlValues) . ')';
        } else {
            $operator = $operator === 'IN' ? '=' : '<>';
            $sql = $column . $operator . reset($sqlValues);
        }

        return $nullCondition !== null && $nullConditionOperator !== null
            ? sprintf('%s %s %s', $sql, $nullConditionOperator, $nullCondition)
            : $sql;
    }

    /**
     * Builds `$values` to use in condition.
     *
     * @param iterable<mixed> $values
     * @param ParamsType $params The binding parameters.
     *
     * @throws InvalidArgumentException
     *
     * @return string[]
     */
    protected function buildValues(string $column, iterable $values, array &$params = []): array
    {
        $sqlValues = [];

        foreach ($values as $value) {
            if (is_array($value) || $value instanceof ArrayAccess) {
                $value = $value[$column] ?? null;
            }

            if ($value === null) {
                continue;
            }

            $sqlValues[] = $this->queryBuilder->buildValue($value, $params); // @phpstan-ignore parameterByRef.type
        }

        return $sqlValues;
    }

    /**
     * Build SQL for composite `IN` condition.
     *
     * @throws NotSupportedException
     *
     * @param array<string|ExpressionInterface>|string $columns
     * @param ParamsType $params The binding parameters.
     */
    protected function buildSubqueryInCondition(
        string $operator,
        array|string $columns,
        ExpressionInterface $values,
        array &$params = [],
    ): string {
        $query = '';
        $sql = $this->queryBuilder->buildExpression($values, $params);

        if (is_array($columns)) {
            $preparedColumns = [];
            foreach ($columns as $column) {
                if ($column instanceof ExpressionInterface) {
                    $preparedColumns[] = $this->queryBuilder->buildExpression($column);
                    continue;
                }
                $preparedColumns[] = $this->queryBuilder->getQuoter()->quoteColumnName($column);
            }
            return '(' . implode(', ', $preparedColumns) . ") $operator $sql";
        }

        if (str_contains($columns, '(')) {
            return $query;
        }

        $columns = $this->queryBuilder->getQuoter()->quoteColumnName($columns);
        return "$columns $operator $sql";
    }

    /**
     * Builds an SQL statement for checking the existence of rows with the specified composite column values.
     *
     * @throws InvalidArgumentException
     * @throws NotSupportedException
     *
     * @param array<string|ExpressionInterface> $columns
     * @param iterable<mixed> $values
     * @param ParamsType $params The binding parameters.
     */
    protected function buildCompositeInCondition(
        ?string $operator,
        array $columns,
        iterable|Iterator $values,
        array &$params = [],
    ): string {
        $vss = [];

        /** @var string[][] $values */
        foreach ($values as $value) {
            $vs = [];
            foreach ($columns as $column) {
                if ($column instanceof ExpressionInterface) {
                    $column = $this->queryBuilder->buildExpression($column);
                }

                $vs[] = isset($value[$column])
                    ? $this->queryBuilder->buildValue($value[$column], $params) // @phpstan-ignore parameterByRef.type
                    : 'NULL';
            }
            $vss[] = '(' . implode(', ', $vs) . ')';
        }

        if (empty($vss)) {
            return $operator === 'IN' ? '0=1' : '';
        }

        $sqlColumns = [];

        foreach ($columns as $column) {
            if ($column instanceof ExpressionInterface) {
                $sqlColumns[] = $this->queryBuilder->buildExpression($column);
                continue;
            }

            $sqlColumns[] = !str_contains($column, '(')
                ? $this->queryBuilder->getQuoter()->quoteColumnName($column) : $column;
        }

        return '(' . implode(', ', $sqlColumns) . ") $operator (" . implode(', ', $vss) . ')';
    }

    /**
     * The Builds are `null/is` not `null` condition for column based on the operator.
     */
    protected function getNullCondition(string $operator, string $column): string
    {
        $column = $this->queryBuilder->getQuoter()->quoteColumnName($column);

        if ($operator === 'IN') {
            return sprintf('%s IS NULL', $column);
        }

        return sprintf('%s IS NOT NULL', $column);
    }

    /**
     * @param Traversable<array-key, mixed> $traversableObject
     *
     * @return mixed[]
     */
    protected function getRawValuesFromTraversableObject(Traversable $traversableObject): array
    {
        $rawValues = [];

        foreach ($traversableObject as $value) {
            if (is_array($value)) {
                $values = array_values($value);
                $rawValues = array_merge($rawValues, $values);
            } else {
                $rawValues[] = $value;
            }
        }

        return $rawValues;
    }
}
