<?php

declare(strict_types=1);

namespace Yiisoft\Db\Tests\Db\QueryBuilder;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Yiisoft\Db\Constant\ReferentialAction;
use Yiisoft\Db\Constraint\ForeignKey;
use Yiisoft\Db\QueryBuilder\AbstractColumnDefinitionBuilder;
use Yiisoft\Db\Schema\Column\ColumnBuilder;
use Yiisoft\Db\Schema\Column\ColumnInterface;
use Yiisoft\Db\Tests\Support\Stub\ColumnDefinitionBuilder;
use Yiisoft\Db\Tests\Support\TestHelper;

/**
 * @group db
 */
final class ColumnDefinitionBuilderTest extends TestCase
{
    public function testBuildAlter(): void
    {
        $db = TestHelper::createSqliteMemoryConnection();
        $qb = $db->getQueryBuilder();

        $cdb = new ColumnDefinitionBuilder($qb);

        $column = ColumnBuilder::integer();

        $this->assertEquals($cdb->build($column), $cdb->buildAlter($column));
    }

    public function testBuildEmptyDefaultForUuid(): void
    {
        $db = TestHelper::createSqliteMemoryConnection();
        $qb = $db->getQueryBuilder();

        $cdb = new class ($qb) extends AbstractColumnDefinitionBuilder {
            protected function getDbType(ColumnInterface $column): string
            {
                return 'uuid';
            }
        };

        $column = ColumnBuilder::uuidPrimaryKey();

        $this->assertSame('uuid PRIMARY KEY', $cdb->build($column));
    }

    public function testBuildInlineReference(): void
    {
        $builder = TestHelper::createSqliteMemoryConnection()->getQueryBuilder()->getColumnDefinitionBuilder();
        $column = ColumnBuilder::integer()->reference(new ForeignKey(
            foreignTableName: 'parent',
            foreignColumnNames: ['id'],
            onDelete: ReferentialAction::CASCADE,
        ));

        $this->assertSame('integer REFERENCES [parent] ([id]) ON DELETE CASCADE', $builder->build($column));
    }

    public function testBuildForeignKey(): void
    {
        $builder = TestHelper::createSqliteMemoryConnection()->getQueryBuilder()->getColumnDefinitionBuilder();
        $fk = new ForeignKey(
            name: 'fk order',
            columnNames: ['tenant id', 'order_id'],
            foreignSchemaName: 'sales',
            foreignTableName: 'order',
            foreignColumnNames: ['tenant', 'id'],
            onDelete: ReferentialAction::CASCADE,
            onUpdate: ReferentialAction::RESTRICT,
        );

        $this->assertSame(
            'CONSTRAINT [fk order] FOREIGN KEY ([tenant id], [order_id])'
            . ' REFERENCES [sales].[order] ([tenant], [id]) ON DELETE CASCADE ON UPDATE RESTRICT',
            $builder->buildForeignKey($fk),
        );
    }

    public function testBuildUnnamedForeignKeyReferencingPrimaryKey(): void
    {
        $builder = TestHelper::createSqliteMemoryConnection()->getQueryBuilder()->getColumnDefinitionBuilder();
        $fk = new ForeignKey(columnNames: ['parent_id'], foreignTableName: 'parent');

        $this->assertSame('FOREIGN KEY ([parent_id]) REFERENCES [parent]', $builder->buildForeignKey($fk));
    }

    public function testBuildForeignKeyWithoutLocalColumns(): void
    {
        $builder = TestHelper::createSqliteMemoryConnection()->getQueryBuilder()->getColumnDefinitionBuilder();

        $this->expectException(InvalidArgumentException::class);
        $builder->buildForeignKey(new ForeignKey(foreignTableName: 'parent'));
    }

    public function testBuildForeignKeyWithoutReferencedTable(): void
    {
        $builder = TestHelper::createSqliteMemoryConnection()->getQueryBuilder()->getColumnDefinitionBuilder();

        $this->expectException(InvalidArgumentException::class);
        $builder->buildForeignKey(new ForeignKey(columnNames: ['parent_id']));
    }

    public function testBuildForeignKeyWithUnknownDeleteAction(): void
    {
        $builder = TestHelper::createSqliteMemoryConnection()->getQueryBuilder()->getColumnDefinitionBuilder();
        $fk = new ForeignKey(columnNames: ['parent_id'], foreignTableName: 'parent', onDelete: 'UNKNOWN');

        $this->expectException(InvalidArgumentException::class);
        $builder->buildForeignKey($fk);
    }

    public function testBuildForeignKeyWithUnknownUpdateAction(): void
    {
        $builder = TestHelper::createSqliteMemoryConnection()->getQueryBuilder()->getColumnDefinitionBuilder();
        $fk = new ForeignKey(columnNames: ['parent_id'], foreignTableName: 'parent', onUpdate: 'UNKNOWN');

        $this->expectException(InvalidArgumentException::class);
        $builder->buildForeignKey($fk);
    }
}
