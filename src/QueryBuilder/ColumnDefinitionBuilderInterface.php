<?php

declare(strict_types=1);

namespace Yiisoft\Db\QueryBuilder;

use InvalidArgumentException;
use Yiisoft\Db\Constraint\ForeignKey;
use Yiisoft\Db\Exception\NotSupportedException;
use Yiisoft\Db\Schema\Column\ColumnInterface;

interface ColumnDefinitionBuilderInterface
{
    /**
     * Builds column definition based on given column instance.
     *
     * @param ColumnInterface $column the column instance which should be converted into a string representation.
     *
     * @return string the column SQL definition.
     *
     * @throws NotSupportedException If the column definition cannot be built for the specific DBMS.
     */
    public function build(ColumnInterface $column): string;

    /**
     * Builds column definition for `ALTER` operation based on given column instance.
     */
    public function buildAlter(ColumnInterface $column): string;

    /**
     * Builds a table-level foreign key constraint for use in a CREATE TABLE statement.
     * An empty constraint name omits the CONSTRAINT clause. If no referenced columns are
     * specified, the database must support referencing the primary key implicitly.
     *
     * @throws InvalidArgumentException If the local columns or referenced table are missing,
     * or a referential action is unknown.
     * @throws NotSupportedException If the DBMS cannot build the definition.
     */
    public function buildForeignKey(ForeignKey $fk): string;

    /**
     * Builds the type definition for the column. For example: `varchar(128)` or `decimal(10,2)`.
     *
     * @return string A string containing the column type definition.
     */
    public function buildType(ColumnInterface $column): string;
}
