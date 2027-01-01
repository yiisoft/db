<?php

declare(strict_types=1);

namespace Yiisoft\Db\Schema\Column;

use InvalidArgumentException;
use Yiisoft\Db\Constant\ColumnType;
use Yiisoft\Db\Constraint\ForeignKey;

use function array_key_exists;
use function property_exists;

/**
 * Represents the metadata of a column in a database table.
 *
 * It provides information about the column's type, size, scale, and other details.
 *
 * The `Column` class is used to store and retrieve metadata about a column in a database table.
 *
 * It's typically used in conjunction with the TableSchema class, which represents the metadata of a database table as a
 * whole.
 *
 * Here is an example of how to use the `Column` class:
 *
 * ```php
 * use Yiisoft\Db\Schema\IntegerColumn;
 *
 * $column = (new IntegerColumn())
 *     ->notNull()
 *     ->dbType('int')
 *     ->size(11)
 *     ->defaultValue(0)
 *     ->autoIncrement()
 *     ->primaryKey();
 * ```
 */
abstract class AbstractColumn implements ColumnInterface
{
    /**
     * @var ColumnType::* The default column abstract type
     */
    protected const DEFAULT_TYPE = ColumnType::STRING;

    /**
     * @var mixed $defaultValue The default value of the column.
     */
    private mixed $defaultValue;

    /**
     * @var ColumnType::* The column abstract type
     */
    private string $type;

    /**
     * @param ColumnType::* $type The column's abstract type.
     * @param bool $autoIncrement Whether the column is auto-incremental.
     * @param string|null $check The check constraint for the column.
     * @param string|null $comment The column's comment.
     * @param bool $computed Whether the column is a computed column.
     * @param string|null $dbType The column's database type.
     * @param string|null $extra Any extra information that needs to be appended to the column's definition.
     * @param bool $primaryKey Whether the column is a primary key.
     * @param string|null $name The column's name.
     * @param bool|null $notNull Whether the column is not nullable.
     * @param ForeignKey|null $reference The foreign key constraint.
     * @param int|null $scale The number of digits to the right of the decimal point.
     * @param int|null $size The column's size.
     * @param bool $unique Whether the column is unique.
     * @param bool $unsigned Whether the column is unsigned.
     * @param mixed ...$args Additional arguments to be passed to the constructor.
     */
    public function __construct(
        ?string $type = null,
        private bool $autoIncrement = false,
        private ?string $check = null,
        private ?string $comment = null,
        private bool $computed = false,
        private ?string $dbType = null,
        private ?string $extra = null,
        private bool $primaryKey = false,
        private ?string $name = null,
        private ?bool $notNull = null,
        private ?ForeignKey $reference = null,
        private ?int $scale = null,
        private ?int $size = null,
        private bool $unique = false,
        private bool $unsigned = false,
        mixed ...$args,
    ) {
        $this->type = $type ?? static::DEFAULT_TYPE;

        if (array_key_exists('defaultValue', $args)) {
            $this->defaultValue = $args['defaultValue'];
            unset($args['defaultValue']);
        }

        /** @var array<string, mixed> $args */
        foreach ($args as $property => $value) {
            if (property_exists($this, $property)) {
                $this->{$property} = $value;
            }
        }
    }

    public function autoIncrement(bool $autoIncrement = true): static
    {
        $this->autoIncrement = $autoIncrement;
        return $this;
    }

    public function check(?string $check): static
    {
        $this->check = $check;
        return $this;
    }

    public function comment(?string $comment): static
    {
        $this->comment = $comment;
        return $this;
    }

    public function computed(bool $computed = true): static
    {
        $this->computed = $computed;
        return $this;
    }

    public function dbType(?string $dbType): static
    {
        $this->dbType = $dbType;
        return $this;
    }

    public function defaultValue(mixed $defaultValue): static
    {
        $this->defaultValue = $defaultValue;
        return $this;
    }

    public function extra(?string $extra): static
    {
        $this->extra = $extra;
        return $this;
    }

    public function getCheck(): ?string
    {
        return $this->check;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function getDbType(): ?string
    {
        return $this->dbType;
    }

    public function getDefaultValue(): mixed
    {
        return $this->defaultValue ?? null;
    }

    public function getExtra(): ?string
    {
        return $this->extra;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getReference(): ?ForeignKey
    {
        return $this->reference;
    }

    public function getScale(): ?int
    {
        return $this->scale;
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function hasDefaultValue(): bool
    {
        return property_exists($this, 'defaultValue'); // @phpstan-ignore function.alreadyNarrowedType
    }

    public function isAutoIncrement(): bool
    {
        return $this->autoIncrement;
    }

    public function isComputed(): bool
    {
        return $this->computed;
    }

    public function isNotNull(): ?bool
    {
        return $this->notNull;
    }

    public function isPrimaryKey(): bool
    {
        return $this->primaryKey;
    }

    public function isUnique(): bool
    {
        return $this->unique;
    }

    public function isUnsigned(): bool
    {
        return $this->unsigned;
    }

    public function notNull(?bool $notNull = true): static
    {
        $this->notNull = $notNull;
        return $this;
    }

    public function null(): static
    {
        $this->notNull = false;
        return $this;
    }

    public function primaryKey(bool $primaryKey = true): static
    {
        $this->primaryKey = $primaryKey;
        return $this;
    }

    public function reference(?ForeignKey $reference): static
    {
        $this->reference = $reference;
        return $this;
    }

    public function scale(?int $scale): static
    {
        $this->scale = $scale;
        return $this;
    }

    public function size(?int $size): static
    {
        $this->size = $size;
        return $this;
    }

    public function type(string $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function unique(bool $unique = true): static
    {
        $this->unique = $unique;
        return $this;
    }

    public function unsigned(bool $unsigned = true): static
    {
        $this->unsigned = $unsigned;
        return $this;
    }

    public function withName(?string $name): static
    {
        $new = clone $this;
        $new->name = $name;
        return $new;
    }

    protected function throwWrongTypeException(string $type): never
    {
        throw new InvalidArgumentException("Wrong $type value for $this->type column.");
    }
}
