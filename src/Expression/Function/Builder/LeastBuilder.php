<?php

declare(strict_types=1);

namespace Yiisoft\Db\Expression\Function\Builder;

use Yiisoft\Db\Expression\Function\Least;
use Yiisoft\Db\Expression\Function\MultiOperandFunction;

use function implode;

/**
 * Builds SQL `LEAST()` function expressions for {@see Least} objects.
 *
 * @extends MultiOperandFunctionBuilder<Least>
  * @phpstan-import-type ParamsType from \Yiisoft\Db\Connection\ConnectionInterface
 */
final class LeastBuilder extends MultiOperandFunctionBuilder
{
    /**
     * Builds a SQL `LEAST()` function expression from the given {@see Least} object.
     *
     * @param Least $expression The expression to build.
     * @param ParamsType $params The parameters to bind.
     *
     * @return string The SQL `LEAST()` function expression.
     */
    protected function buildFromExpression(MultiOperandFunction $expression, array &$params): string
    {
        $builtOperands = [];

        foreach ($expression->getOperands() as $operand) {
            $builtOperands[] = $this->buildOperand($operand, $params);
        }

        return 'LEAST(' . implode(', ', $builtOperands) . ')';
    }
}
