<?php

declare(strict_types=1);

namespace Yiisoft\Db\QueryBuilder\Condition;

use InvalidArgumentException;
use Stringable;
use Yiisoft\Db\Expression\ExpressionInterface;

use function is_int;
use function is_string;
use function sprintf;

/**
 * Condition that represents `LIKE` operator.
 */
abstract class AbstractLike implements ConditionInterface
{
    private const DEFAULT_ESCAPE = true;
    private const DEFAULT_MODE = LikeMode::Contains;
    private const DEFAULT_CONJUNCTION = LikeConjunction::And;

    /**
     * @param ExpressionInterface|string $column The column name.
     * @param ExpressionInterface|int|iterable<mixed>|string|Stringable|null $value The value to the right of operator.
     * @param bool|null $caseSensitive Whether the comparison is case-sensitive. `null` means using the default
     * behavior.
     * @param bool $escape Whether to escape the value. Defaults to `true`. If `false`, the value will be used as is
     * without escaping.
     * @param LikeMode $mode The mode for the LIKE operation (contains, starts with, ends with or custom pattern).
     * @param LikeConjunction $conjunction The conjunction to use for combining multiple LIKE conditions.
     */
    final public function __construct(
        public readonly string|ExpressionInterface $column,
        public readonly iterable|int|string|Stringable|ExpressionInterface|null $value,
        public readonly ?bool $caseSensitive = null,
        public readonly bool $escape = self::DEFAULT_ESCAPE,
        public readonly LikeMode $mode = self::DEFAULT_MODE,
        public readonly LikeConjunction $conjunction = self::DEFAULT_CONJUNCTION,
    ) {}

    /**
     * Creates a condition based on the given operator and operands.
     *
     * @throws InvalidArgumentException If the number of operands isn't 2.
     */
    final public static function fromArrayDefinition(string $operator, array $operands): static
    {
        if (!isset($operands[0], $operands[1])) {
            throw new InvalidArgumentException("Operator '$operator' requires two operands.");
        }

        if (isset($operands['mode'])) {
            $mode = $operands['mode'];
            if (!$mode instanceof LikeMode) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Operator "%s" requires "mode" to be an instance of %s. Got %s.',
                        $operator,
                        LikeMode::class,
                        get_debug_type($mode),
                    ),
                );
            }
        } else {
            $mode = self::DEFAULT_MODE;
        }

        if (isset($operands['conjunction'])) {
            $conjunction = $operands['conjunction'];
            if (!$conjunction instanceof LikeConjunction) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Operator "%s" requires "conjunction" to be an instance of %s. Got %s.',
                        $operator,
                        LikeConjunction::class,
                        get_debug_type($conjunction),
                    ),
                );
            }
        } else {
            $conjunction = self::DEFAULT_CONJUNCTION;
        }

        return new static(
            self::validateColumn($operator, $operands[0]),
            self::validateValue($operator, $operands[1]),
            isset($operands['caseSensitive']) ? (bool) $operands['caseSensitive'] : null,
            isset($operands['escape']) ? (bool) $operands['escape'] : self::DEFAULT_ESCAPE,
            $mode,
            $conjunction,
        );
    }

    /**
     * Validates the given column to be `string` or `ExpressionInterface`.
     *
     * @throws InvalidArgumentException
     */
    private static function validateColumn(string $operator, mixed $column): string|ExpressionInterface
    {
        if (is_string($column) || $column instanceof ExpressionInterface) {
            return $column;
        }

        throw new InvalidArgumentException("Operator '$operator' requires column to be string or ExpressionInterface.");
    }

    /**
     * Validates the given values to be `string`, `int`, `iterable` or `ExpressionInterface`.
     *
     * @throws InvalidArgumentException If the values aren't `string`, `int`, `iterable` or `ExpressionInterface`.
     *
     * @return iterable<mixed>|int|string|ExpressionInterface|null
     */
    private static function validateValue(
        string $operator,
        mixed $value,
    ): iterable|int|string|ExpressionInterface|null {
        if (
            is_string($value)
            || is_iterable($value)
            || is_int($value)
            || $value instanceof ExpressionInterface
            || $value === null
        ) {
            return $value;
        }

        throw new InvalidArgumentException(
            "Operator '$operator' requires value to be string, int, iterable or ExpressionInterface.",
        );
    }
}
