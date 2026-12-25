<?php

declare(strict_types=1);

namespace Yiisoft\Db\QueryBuilder\Condition\Builder;

use InvalidArgumentException;
use Yiisoft\Db\Exception\NotSupportedException;
use Yiisoft\Db\Expression\ExpressionBuilderInterface;
use Yiisoft\Db\Expression\ExpressionInterface;
use Yiisoft\Db\QueryBuilder\Condition\AndX;
use Yiisoft\Db\QueryBuilder\Condition\OrX;
use Yiisoft\Db\QueryBuilder\QueryBuilderInterface;

use function count;
use function implode;
use function is_array;
use function reset;

/**
 * Build an object of {@see AndX} or {@see OrX} into SQL expressions.
 *
 * @implements ExpressionBuilderInterface<AndX|OrX>
 * @phpstan-import-type ParamsType from \Yiisoft\Db\Connection\ConnectionInterface
 */
final class LogicalBuilder implements ExpressionBuilderInterface
{
    public function __construct(
        private readonly QueryBuilderInterface $queryBuilder,
    ) {}

    /**
     * Build SQL for {@see AndX} or {@see OrX}.
     *
     * @param AndX|OrX $expression
     *
     * @throws InvalidArgumentException
     * @throws NotSupportedException
     */
    public function build(ExpressionInterface $expression, array &$params = []): string
    {
        $parts = $this->buildExpressions($expression->expressions, $params); // @phpstan-ignore argument.type

        if (empty($parts)) {
            return '';
        }

        if (count($parts) === 1) {
            return (string) reset($parts);
        }

        $operator = match ($expression::class) {
            AndX::class => 'AND',
            OrX::class => 'OR',
        };

        return '(' . implode(") $operator (", $parts) . ')';
    }

    /**
     * @throws InvalidArgumentException
     * @throws NotSupportedException
     *
     * @param array<mixed[]|ExpressionInterface|scalar> $expressions
     * @return list<scalar>
     * @param ParamsType $params The binding parameters.
     */
    private function buildExpressions(array $expressions, array &$params = []): array
    {
        $parts = [];

        foreach ($expressions as $conditionValue) {
            if (is_array($conditionValue)) {
                $conditionValue = $this->queryBuilder->buildCondition($conditionValue, $params);
            }

            if ($conditionValue instanceof ExpressionInterface) {
                $conditionValue = $this->queryBuilder->buildExpression($conditionValue, $params);
            }

            if ($conditionValue !== '') {
                $parts[] = $conditionValue;
            }
        }

        return $parts;
    }
}
