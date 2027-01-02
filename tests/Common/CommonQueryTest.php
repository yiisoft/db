<?php

declare(strict_types=1);

namespace Yiisoft\Db\Tests\Common;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Yiisoft\Db\Expression\CompositeExpression;
use Yiisoft\Db\Expression\Expression;
use Yiisoft\Db\Expression\ExpressionInterface;
use Yiisoft\Db\Expression\Value\Identifier;
use Yiisoft\Db\Query\Query;
use Yiisoft\Db\Query\QueryInterface;
use Yiisoft\Db\Query\WithQuery;
use Yiisoft\Db\QueryBuilder\Condition\LikeConjunction;
use Yiisoft\Db\Schema\Column\ColumnBuilder;
use Yiisoft\Db\Tests\Provider\QueryProvider;
use Yiisoft\Db\Tests\Support\IntegrationTestCase;
use stdClass;

use function array_keys;
use function iterator_to_array;

use const SORT_ASC;
use const SORT_DESC;

abstract class CommonQueryTest extends IntegrationTestCase
{
    public function testAddGroupByExpression(): void
    {
        $db = $this->getSharedConnection();

        $expression = new Expression('[[id]] + 1');
        $query = new Query($db);
        $query->addGroupBy($expression);

        $this->assertSame([$expression], $query->getGroupBy());
    }

    public function testAddOrderByEmpty(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->addOrderBy([]);

        $this->assertSame([], $query->getOrderBy());
    }

    public function testAddParamsWithNameInt(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->params([1 => 'value']);
        $query->addParams([2 => 'test']);

        $this->assertSame([1 => 'value', 2 => 'test'], $query->getParams());
    }

    public function testAndFilterCompare(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $result = $query->andFilterCompare('name', null);

        $this->assertInstanceOf(QueryInterface::class, $result);
        $this->assertNull($query->getWhere());

        $query->andFilterCompare('name', '');

        $this->assertNull($query->getWhere());

        $query->andFilterCompare('name', 'John Doe');
        $condition = ['=', 'name', 'John Doe'];

        $this->assertSame($condition, $query->getWhere());

        $condition = ['and', $condition, ['like', 'name', 'Doe']];
        $query->andFilterCompare('name', 'Doe', 'like');

        $this->assertSame($condition, $query->getWhere());

        $condition[] = ['>', 'rating', '9'];
        $query->andFilterCompare('rating', '>9');

        $this->assertSame($condition, $query->getWhere());

        $condition[] = ['<=', 'value', '100'];
        $query->andFilterCompare('value', '<=100');

        $this->assertSame($condition, $query->getWhere());
    }

    public function testAndFilterHaving(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $result = $query->andFilterHaving(['>', 'id', 1]);

        $this->assertInstanceOf(QueryInterface::class, $result);
        $this->assertSame(['>', 'id', 1], $query->getHaving());

        $query->andFilterHaving(['>', 'id', 2]);

        $this->assertSame(['and', ['>', 'id', 1], ['>', 'id', 2]], $query->getHaving());
    }

    public function testAndFilterHavingWithKeyValueFormat(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $result = $query->andFilterHaving(['status' => 1]);

        $this->assertInstanceOf(QueryInterface::class, $result);
        $this->assertSame(['status' => 1], $query->getHaving());
    }

    public function testCount(): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $count = (new Query($db))->from('customer')->count();

        $this->assertEquals(3, $count);

        $count = (new Query($db))->from('customer')->where(['status' => 2])->count();

        $this->assertEquals(1, $count);

        $count = (new Query($db))
            ->select('[[status]], COUNT([[id]]) cnt')
            ->from('customer')
            ->groupBy('status')
            ->count();

        $this->assertEquals(2, $count);

        // Testing that orderBy() should be ignored here as it does not affect the count anyway.
        $count = (new Query($db))->from('customer')->orderBy('status')->count();

        $this->assertEquals(3, $count);

        $count = (new Query($db))->from('customer')->orderBy('id')->limit(1)->count();

        $this->assertEquals(3, $count);
    }

    public function testIdentifier(): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $names = $db->select(['name' => new Identifier('customer.name')])
            ->from('customer')
            ->where(['=', new Identifier(['customer', 'status']), 1])
            ->orderBy([new CompositeExpression([new Identifier('customer.id'), 'DESC'])])
            ->column();

        $this->assertSame(['user2', 'user1'], $names);
    }

    public static function dataIdentifierColumnName(): iterable
    {
        yield 'function call' => ['LOWER(name)'];
        yield 'dot' => ['na.me'];
        yield 'asterisk' => ['*'];
        yield 'statement' => ['x; DROP TABLE t'];
    }

    #[DataProvider('dataIdentifierColumnName')]
    public function testIdentifierColumnName(string $columnName): void
    {
        $db = $this->getSharedConnection();
        $quoter = $db->getQuoter();
        $table = $quoter->quoteIdentifier('identifier_test');
        $column = $quoter->quoteIdentifier($columnName);

        $this->dropTable('identifier_test');
        $db->createCommand(
            "CREATE TABLE $table ($column "
            . $db->getQueryBuilder()->buildColumnDefinition(ColumnBuilder::string(10)) . ')',
        )->execute();
        $db->createCommand("INSERT INTO $table ($column) VALUES ('a')")->execute();
        $db->createCommand("INSERT INTO $table ($column) VALUES ('b')")->execute();
        $db->createCommand("INSERT INTO $table ($column) VALUES ('c')")->execute();

        $values = $db->select(['value' => new Identifier(['identifier_test', $columnName])])
            ->from('identifier_test')
            ->where(['<>', new Identifier([$columnName]), 'c'])
            ->orderBy([new CompositeExpression([new Identifier([$columnName]), 'DESC'])])
            ->column();

        $this->assertSame(['b', 'a'], $values);

        $this->dropTable('identifier_test');
    }

    public function testEmulateExecution(): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $rows = (new Query($db))->from('customer')->emulateExecution()->all();

        $this->assertSame([], $rows);

        $row = (new Query($db))->from('customer')->emulateExecution()->one();

        $this->assertNull($row);

        $exists = (new Query($db))->from('customer')->emulateExecution()->exists();

        $this->assertFalse($exists);

        $count = (new Query($db))->from('customer')->emulateExecution()->count();

        $this->assertSame(0, $count);

        $sum = (new Query($db))->from('customer')->emulateExecution()->sum('id');

        $this->assertNull($sum);

        $sum = (new Query($db))->from('customer')->emulateExecution()->average('id');

        $this->assertNull($sum);

        $max = (new Query($db))->from('customer')->emulateExecution()->max('id');

        $this->assertNull($max);

        $min = (new Query($db))->from('customer')->emulateExecution()->min('id');

        $this->assertNull($min);

        $scalar = (new Query($db))->select(['id'])->from('customer')->emulateExecution()->scalar();

        $this->assertNull($scalar);

        $column = (new Query($db))->select(['id'])->from('customer')->emulateExecution()->column();
        $this->assertSame([], $column);
    }

    public function testFilterHavingWithKeyValueFormat(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->filterHaving(['id' => 0, 'title' => '   ', 'author_ids' => []]);

        $this->assertSame(['id' => 0], $query->getHaving());

        $query->andFilterHaving(['status' => null]);

        $this->assertSame(['id' => 0], $query->getHaving());

        $query->orFilterHaving(['name' => '']);

        $this->assertSame(['id' => 0], $query->getHaving());
    }

    public function testFilterHavingWithOperatorFormat(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $condition = ['like', 'name', 'Alex'];
        $query->filterHaving($condition);

        $this->assertSame($condition, $query->getHaving());

        $query->andFilterHaving(['between', 'id', null, null]);

        $this->assertSame($condition, $query->getHaving());

        $query->orFilterHaving(['not between', 'id', null, null]);

        $this->assertSame($condition, $query->getHaving());

        $query->andFilterHaving(['in', 'id', []]);

        $this->assertSame($condition, $query->getHaving());

        $query->andFilterHaving(['not in', 'id', []]);

        $this->assertSame($condition, $query->getHaving());

        $query->andFilterHaving(['like', 'id', '']);

        $this->assertSame($condition, $query->getHaving());

        $query->andFilterHaving(['like', 'id', '', 'conjunction' => LikeConjunction::Or]);

        $this->assertSame($condition, $query->getHaving());

        $query->andFilterHaving(['not like', 'id', '   ']);

        $this->assertSame($condition, $query->getHaving());

        $query->andFilterHaving(['not like', 'id', null, 'conjunction' => LikeConjunction::Or]);

        $this->assertSame($condition, $query->getHaving());

        $query->andFilterHaving(['or', ['eq', 'id', null], ['eq', 'id', []]]);

        $this->assertSame($condition, $query->getHaving());
    }

    public function testFilterRecursively(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->filterWhere(
            ['and', ['like', 'name', ''], ['like', 'title', ''], ['id' => 1], ['not', ['like', 'name', '']]],
        );

        $this->assertSame(['and', ['id' => 1]], $query->getWhere());
    }

    public function testFilterWhereWithKeyValueFormat(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->filterWhere(['id' => 0, 'title' => '   ', 'author_ids' => []]);

        $this->assertSame(['id' => 0], $query->getWhere());

        $query->andFilterWhere(['status' => null]);

        $this->assertSame(['id' => 0], $query->getWhere());

        $query->orFilterWhere(['name' => '']);

        $this->assertSame(['id' => 0], $query->getWhere());
    }

    public function testFilterWhereWithOperatorFormat(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $condition = ['like', 'name', 'Alex'];
        $query->filterWhere($condition);

        $this->assertSame($condition, $query->getWhere());

        $query->andFilterWhere(['between', 'id', null, null]);

        $this->assertSame($condition, $query->getWhere());

        $query->orFilterWhere(['not between', 'id', null, null]);

        $this->assertSame($condition, $query->getWhere());

        $query->andFilterWhere(['in', 'id', []]);

        $this->assertSame($condition, $query->getWhere());

        $query->andFilterWhere(['not in', 'id', []]);

        $this->assertSame($condition, $query->getWhere());

        $query->andFilterWhere(['like', 'id', '']);

        $this->assertSame($condition, $query->getWhere());

        $query->andFilterWhere(['like', 'id', '', 'conjunction' => LikeConjunction::Or]);

        $this->assertSame($condition, $query->getWhere());

        $query->andFilterWhere(['not like', 'id', '   ']);

        $this->assertSame($condition, $query->getWhere());

        $query->andFilterWhere(['not like', 'id', null, 'conjunction' => LikeConjunction::Or]);

        $this->assertSame($condition, $query->getWhere());

        $query->andFilterWhere(['or', ['eq', 'id', null], ['eq', 'id', []]]);

        $this->assertSame($condition, $query->getWhere());
    }

    public function testFrom(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->from('user');

        $this->assertSame(['user'], $query->getFrom());
    }

    public function testFromTableIsArrayWithExpression(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $tables = new Expression('(SELECT id,name FROM user) u');
        $query->from($tables);
        $from = $query->getFrom();

        $this->assertIsArray($from);
        $this->assertInstanceOf(ExpressionInterface::class, $from[0]);
    }

    public function testGroup(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->groupBy('team');

        $this->assertSame(['team'], $query->getGroupBy());

        $query->addGroupBy('company');

        $this->assertSame(['team', 'company'], $query->getGroupBy());

        $query->addGroupBy('age');

        $this->assertSame(['team', 'company', 'age'], $query->getGroupBy());
    }

    public function testHaving(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->having('id = :id', [':id' => 1]);

        $this->assertSame('id = :id', $query->getHaving());
        $this->assertSame([':id' => 1], $query->getParams());

        $query->andHaving('name = :name', [':name' => 'something']);
        $this->assertSame(['and', 'id = :id', 'name = :name'], $query->getHaving());
        $this->assertSame([':id' => 1, ':name' => 'something'], $query->getParams());

        $query->andHaving('is_active = :is_active', [':is_active' => true]);
        $this->assertSame(['and', 'id = :id', 'name = :name', 'is_active = :is_active'], $query->getHaving());
        $this->assertSame([':id' => 1, ':name' => 'something', ':is_active' => true], $query->getParams());

        $query->orHaving('age = :age', [':age' => '30']);
        $this->assertSame(
            ['or', ['and', 'id = :id', 'name = :name', 'is_active = :is_active'], 'age = :age'],
            $query->getHaving(),
        );
        $this->assertSame(
            [':id' => 1, ':name' => 'something', ':is_active' => true, ':age' => '30'],
            $query->getParams(),
        );
    }

    public function testJoin(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->join('INNER JOIN', 'profile', 'user.id = profile.user_id');

        $this->assertSame([['INNER JOIN', 'profile', 'user.id = profile.user_id']], $query->getJoins());

        $query->join('LEFT JOIN', 'order', 'user.id = order.user_id');

        $this->assertSame(
            [['INNER JOIN', 'profile', 'user.id = profile.user_id'], ['LEFT JOIN', 'order', 'user.id = order.user_id']],
            $query->getJoins(),
        );
    }

    public function testLimitOffset(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->limit(10)->offset(5);

        $this->assertSame(10, $query->getLimit());
        $this->assertSame(5, $query->getOffset());
    }

    public function testOrFilterHavingKeyValueFormat(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->orFilterHaving(['status' => 1]);

        $this->assertSame(['status' => 1], $query->getHaving());
    }

    public function testOrFilterWhereKeyValueFormat(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->orFilterWhere(['status' => 1]);

        $this->assertSame(['status' => 1], $query->getWhere());
    }

    public function testOrder(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->orderBy('team');

        $this->assertSame(['team' => SORT_ASC], $query->getOrderBy());

        $query->addOrderBy('company');

        $this->assertSame(['team' => SORT_ASC, 'company' => SORT_ASC], $query->getOrderBy());

        $query->addOrderBy('age');

        $this->assertSame(['team' => SORT_ASC, 'company' => SORT_ASC, 'age' => SORT_ASC], $query->getOrderBy());

        $query->addOrderBy(['age' => SORT_DESC]);

        $this->assertSame(['team' => SORT_ASC, 'company' => SORT_ASC, 'age' => SORT_DESC], $query->getOrderBy());

        $query->addOrderBy('age ASC, company DESC');

        $this->assertSame(['team' => SORT_ASC, 'company' => SORT_DESC, 'age' => SORT_ASC], $query->getOrderBy());

        $expression1 = new Expression('SUBSTR(name, 3, 4) DESC, x ASC');

        $query->orderBy($expression1);

        $this->assertSame([$expression1], $query->getOrderBy());

        $expression2 = new Expression('SUBSTR(name, 3, 4) DESC, x ASC');

        $query->addOrderBy($expression2);

        $this->assertSame([$expression1, $expression2], $query->getOrderBy());
    }

    public function testRightJoin(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->rightJoin('profile', 'user.id = profile.user_id');

        $this->assertSame([['RIGHT JOIN', 'profile', 'user.id = profile.user_id']], $query->getJoins());
    }

    public function testSelect(): void
    {
        $db = $this->getSharedConnection();

        /* default */
        $query = new Query($db);
        $query->select('*');

        $this->assertSame(['*' => '*'], $query->getSelect());
        $this->assertFalse($query->getDistinct());
        $this->assertNull($query->getSelectOption());

        $query = new Query($db);
        $query->select('id, name', 'something')->distinct();

        $this->assertSame(['id' => 'id', 'name' => 'name'], $query->getSelect());
        $this->assertTrue($query->getDistinct());
        $this->assertSame('something', $query->getSelectOption());

        $query = new Query($db);
        $query->addSelect('email');

        $this->assertSame(['email' => 'email'], $query->getSelect());

        $query = new Query($db);
        $query->select('id, name');
        $query->addSelect('email');

        $this->assertSame(['id' => 'id', 'name' => 'name', 'email' => 'email'], $query->getSelect());

        $query = new Query($db);
        $query->select('name, lastname');
        $query->addSelect('name');

        $this->assertSame(['name' => 'name', 'lastname' => 'lastname'], $query->getSelect());

        $query = new Query($db);
        $query->addSelect(['*', 'abc']);
        $query->addSelect(['*', 'bca']);

        $this->assertSame(['*' => '*', 'abc' => 'abc', 'bca' => 'bca'], $query->getSelect());

        $query = new Query($db);
        $query->addSelect(['field1 as a', 'field 1 as b']);

        $this->assertSame(['a' => 'field1', 'b' => 'field 1'], $query->getSelect());

        $query = new Query($db);
        $query->addSelect(['field1 a', 'field 1 b']);

        $this->assertSame(['a' => 'field1', 'b' => 'field 1'], $query->getSelect());

        $query = new Query($db);
        $query->select(['name' => 'firstname', 'lastname']);
        $query->addSelect(['firstname', 'surname' => 'lastname']);
        $query->addSelect(['firstname', 'lastname']);

        $this->assertSame(
            ['name' => 'firstname', 'lastname' => 'lastname', 'firstname' => 'firstname', 'surname' => 'lastname'],
            $query->getSelect(),
        );

        $query = new Query($db);
        $query->select('name, name, name as X, name as X');

        $this->assertSame(['name' => 'name', 'X' => 'name'], $query->getSelect());

        /**
         * {@see https://github.com/yiisoft/yii2/issues/15676}
         */
        $query = (new Query($db))->select('id');

        $this->assertSame(['id' => 'id'], $query->getSelect());

        $query->select(['id', 'brand_id']);

        $this->assertSame(['id' => 'id', 'brand_id' => 'brand_id'], $query->getSelect());

        /**
         * {@see https://github.com/yiisoft/yii2/issues/15676}
         */
        $query = (new Query($db))->select(['prefix' => 'LEFT(name, 7)', 'prefix_key' => 'LEFT(name, 7)']);

        $this->assertSame(['prefix' => 'LEFT(name, 7)', 'prefix_key' => 'LEFT(name, 7)'], $query->getSelect());

        $query->addSelect(['LEFT(name,7) as test']);

        $this->assertSame(
            ['prefix' => 'LEFT(name, 7)', 'prefix_key' => 'LEFT(name, 7)', 'test' => 'LEFT(name,7)'],
            $query->getSelect(),
        );

        $query->addSelect(['LEFT(name,7) as test']);

        $this->assertSame(
            ['prefix' => 'LEFT(name, 7)', 'prefix_key' => 'LEFT(name, 7)', 'test' => 'LEFT(name,7)'],
            $query->getSelect(),
        );

        $query->addSelect(['test' => 'LEFT(name,7)']);

        $this->assertSame(
            ['prefix' => 'LEFT(name, 7)', 'prefix_key' => 'LEFT(name, 7)', 'test' => 'LEFT(name,7)'],
            $query->getSelect(),
        );

        /**
         * {@see https://github.com/yiisoft/yii2/issues/15731}
         */
        $selectedCols = [
            'total_sum' => 'SUM(f.amount)',
            'in_sum' => 'SUM(IF(f.type = :type_in, f.amount, 0))',
            'out_sum' => 'SUM(IF(f.type = :type_out, f.amount, 0))',
        ];
        $query = (new Query($db))
            ->select($selectedCols)
            ->addParams([':type_in' => 'in', ':type_out' => 'out', ':type_partner' => 'partner']);

        $this->assertSame($selectedCols, $query->getSelect());

        $query->select($selectedCols);

        $this->assertSame($selectedCols, $query->getSelect());

        /**
         * {@see https://github.com/yiisoft/yii2/issues/17384}
         */
        $query = new Query($db);
        $query->select('DISTINCT ON(tour_dates.date_from) tour_dates.date_from, tour_dates.id');

        $this->assertSame(
            ['DISTINCT ON(tour_dates.date_from) tour_dates.date_from', 'tour_dates.id' => 'tour_dates.id'],
            $query->getSelect(),
        );

        $query = new Query($db);
        $query->select(1);
        $query->addSelect(true);
        $query->addSelect(['float' => 12.34]);

        $this->assertSame([1, true, 'float' => 12.34], $query->getSelect());
    }

    public function testSetJoin(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->setJoins(
            [
                ['INNER JOIN', 'table1', 'table1.id = table2.id'],
            ],
        );

        $this->assertSame(
            [
                ['INNER JOIN', 'table1', 'table1.id = table2.id'],
            ],
            $query->getJoins(),
        );
    }

    public function testSetUnion(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->setUnions(['SELECT * FROM table1', 'SELECT * FROM table2']);

        $this->assertSame(['SELECT * FROM table1', 'SELECT * FROM table2'], $query->getUnions());
    }

    public function testShouldEmulateExecution(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $this->assertFalse($query->shouldEmulateExecution());

        $query = new Query($db);
        $query->emulateExecution();

        $this->assertTrue($query->shouldEmulateExecution());
    }

    public function testWhere(): void
    {
        $db = $this->getSharedConnection();

        $query = new Query($db);
        $query->where('id = :id', [':id' => 1]);

        $this->assertSame('id = :id', $query->getWhere());
        $this->assertSame([':id' => 1], $query->getParams());

        $query->andWhere('name = :name', [':name' => 'something']);
        $this->assertSame(['and', 'id = :id', 'name = :name'], $query->getWhere());
        $this->assertSame([':id' => 1, ':name' => 'something'], $query->getParams());

        $query->andWhere('is_active = :is_active', [':is_active' => true]);
        $this->assertSame(['and', 'id = :id', 'name = :name', 'is_active = :is_active'], $query->getWhere());
        $this->assertSame([':id' => 1, ':name' => 'something', ':is_active' => true], $query->getParams());

        $query->orWhere('age = :age', [':age' => '30']);
        $this->assertSame(
            ['or', ['and', 'id = :id', 'name = :name', 'is_active = :is_active'], 'age = :age'],
            $query->getWhere(),
        );
        $this->assertSame(
            [':id' => 1, ':name' => 'something', ':is_active' => true, ':age' => '30'],
            $query->getParams(),
        );
    }

    public function testWithQueries(): void
    {
        $db = $this->getSharedConnection();

        $withQueries = [
            new WithQuery('query1', 'q1'),
            new WithQuery('query2', 'q2'),
        ];
        $query = new Query($db);
        $query->withQueries(...$withQueries);

        $this->assertSame($withQueries, $query->getWithQueries());
    }

    public function testColumnWithIndexBy(): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $query = (new Query($db))
            ->select('customer.name')
            ->from('customer')
            ->indexBy('customer.id');

        $this->assertSame([
            1 => 'user1',
            2 => 'user2',
            3 => 'user3',
        ], $query->column());

        $query = (new Query($db))
            ->select('name')
            ->from('customer')
            ->indexBy('id')
            ->where(['id' => null]);

        $this->assertSame([], $query->column());

        $query = (new Query($db))
            ->select(['name', 'id'])
            ->from('customer')
            ->indexBy(fn(array $row): int|float => $row['id'] * 2)
            ->where(['id' => null]);

        $this->assertSame([], $query->column());
    }

    /**
     * @dataProvider \Yiisoft\Db\Tests\Provider\QueryProvider::filterConditionData
     */
    public function testFilterCondition(array|string $condition, array|string|null $expected): void
    {
        $db = $this->getSharedConnection();

        $query = (new Query($db));
        $this->assertNull($query->getWhere());

        $query->filterWhere($condition);
        $this->assertEquals($expected, $query->getWhere());
    }

    #[DataProviderExternal(QueryProvider::class, 'normalizeOrderBy')]
    public function testNormalizeOrderBy(array|string|Expression $columns, array|string $expected): void
    {
        $db = $this->getSharedConnection();

        $query = (new Query($db));
        $this->assertEquals([], $query->getOrderBy());

        $query->orderBy($columns);
        $this->assertEquals($expected, $query->getOrderBy());
    }

    #[DataProviderExternal(QueryProvider::class, 'normalizeSelect')]
    public function testNormalizeSelect(array|bool|float|int|string|ExpressionInterface $columns, array|string $expected): void
    {
        $db = $this->getSharedConnection();

        $query = (new Query($db));
        $this->assertEquals([], $query->getSelect());

        $query->select($columns);
        $this->assertEquals($expected, $query->getSelect());
    }

    public function testCountGreaterThanPhpIntMax(): void
    {
        $db = $this->getSharedConnection();

        $query = $this->getMockBuilder(Query::class)
            ->setConstructorArgs([$db])
            ->onlyMethods(['queryScalar'])
            ->getMock();

        $query->expects($this->once())
            ->method('queryScalar')
            ->willReturn('12345678901234567890');

        $this->assertSame('12345678901234567890', $query->count());
    }

    public function testResultCallback(): void
    {
        $db = $this->getSharedConnection();

        $query = (new Query($db));

        $this->assertNull($query->getResultCallback());

        $query->resultCallback(fn(array $rows): array => array_map(fn(array $row): stdClass => (object) $row, $rows));

        $this->assertInstanceOf(Closure::class, $query->getResultCallback());

        $query->resultCallback(null);

        $this->assertNull($query->getResultCallback());
    }

    public function testAllEmpty(): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $query = (new Query($db))->from('customer')->where(['id' => 0]);

        $this->assertSame([], $query->all());
    }

    public function testAllWithIndexBy(): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $query = (new Query($db))
            ->from('customer')
            ->indexBy('name');

        $this->assertSame(['user1', 'user2', 'user3'], array_keys($query->all()));

        $query = (new Query($db))
            ->from('customer')
            ->indexBy(fn(array $row): int|float => $row['id'] * 2);

        $this->assertSame([2, 4, 6], array_keys($query->all()));
    }

    public function testColumnIndexByWithClosure()
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $result = (new Query($db))
            ->select(['id', 'name'])
            ->from('customer')
            ->indexBy(fn($row): int|float => $row['id'] * 2)
            ->column();

        $this->assertEquals([2 => '1', 4 => '2', 6 => '3'], $result);
    }

    public function testWithQuery(): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $with = (new Query($db))
            ->distinct()
            ->select(['status'])
            ->from('customer');

        $query = (new Query($db))
            ->withQuery($with, 'statuses')
            ->from('statuses');

        $this->assertEquals(2, $query->count());
    }

    public function testWithQueryRecursive(): void
    {
        $db = $this->getSharedConnection();
        $quoter = $db->getQuoter();
        $isOracle = $db->getDriverName() === 'oci';

        /** Sum 1 to 10 equals 55 */
        $quotedName = $quoter->quoteColumnName('n');
        $union = (new Query($db))
            ->select(new Expression($quotedName . ' + 1'))
            ->from('t')
            ->where(['<', 'n', 10]);

        $with = (new Query($db))
            ->select(new Expression('1'))
            ->from($isOracle ? new Expression('DUAL') : [])
            ->union($union, true);

        $sum = (new Query($db))
            ->withQuery($with, 't(n)', true)
            ->from('t')
            ->sum($quotedName);

        $this->assertEquals(55, $sum);
    }

    public function testSelectWithoutFrom()
    {
        $db = $this->getSharedConnection();

        $query = (new Query($db))->select(new Expression('1'));

        $this->assertEquals(1, $query->scalar());
    }

    public function testCallbackAll(): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $query = (new Query($db))
            ->from('customer')
            ->resultCallback(fn(array $rows): array => array_map(fn(array $row): stdClass => (object) $row, $rows));

        foreach ($query->all() as $row) {
            $this->assertIsObject($row);
        }
    }

    public function testCallbackOne(): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $query = (new Query($db))
            ->from('customer')
            ->where(['id' => 2])
            ->resultCallback(fn(array $rows): array => [(object) $rows[0]]);

        $this->assertIsObject($query->one());
    }

    public function testLikeDefaultCaseSensitive(): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $result = (new Query($db))
            ->select('name')
            ->from('customer')
            ->where(['like', 'name', 'user1'])
            ->scalar();

        $this->assertSame('user1', $result);
    }

    public static function dataLikeCaseSensitive(): iterable
    {
        yield 'sameCase' => ['user1', 'user1'];
        yield 'otherCase' => [false, 'USER1'];
    }

    #[DataProvider('dataLikeCaseSensitive')]
    public function testLikeCaseSensitive(mixed $expected, string $value): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $result = (new Query($db))
            ->select('name')
            ->from('customer')
            ->where(['like', 'name', $value, 'caseSensitive' => true])
            ->scalar();

        $this->assertSame($expected, $result);
    }

    public static function dataLikeCaseInsensitive(): iterable
    {
        yield 'sameCase' => ['user1', 'user1'];
        yield 'otherCase' => ['user1', 'USER1'];
    }

    #[DataProvider('dataLikeCaseInsensitive')]
    public function testLikeCaseInsensitive(mixed $expected, string $value): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $result = (new Query($db))
            ->select('name')
            ->from('customer')
            ->where(['like', 'name', $value, 'caseSensitive' => false])
            ->scalar();

        $this->assertSame($expected, $result);
    }

    public function testBatchWithResultCallback(): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $batch = (new Query($db))
            ->select('name')
            ->from('customer')
            ->limit(2)
            ->resultCallback(
                static fn(array $rows): array => array_map(
                    static fn(array $row): string => $row['name'] . ' (ok)',
                    $rows,
                ),
            )
            ->batch(1);

        $results = [];
        foreach ($batch as $rows) {
            $results[] = $rows;
        }

        $this->assertSame(
            [
                [0 => 'user1 (ok)'],
                [1 => 'user2 (ok)'],
            ],
            $results,
        );
    }

    public function testBatchWithIndexBy(): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $batch = (new Query($db))
            ->select(['name', 'email'])
            ->from('customer')
            ->limit(2)
            ->indexBy('name')
            ->batch(1);

        $results = [];
        foreach ($batch as $rows) {
            $results[] = array_keys($rows);
        }

        $this->assertSame(
            [
                ['user1'],
                ['user2'],
            ],
            $results,
        );
    }

    public static function dataTypecastingWithEqualColumnNames(): iterable
    {
        yield 'last column is used' => [
            ['id as name', 'customer.name'],
            ['name' => 'user1'],
        ];
        yield 'next column keeps its type' => [
            ['customer.id', 'id', 'name'],
            ['id' => 1, 'name' => 'user1'],
        ];
        // SQLite does not provide a type for the last column when all rows are fetched.
        yield 'last column is an expression' => [
            ['id as name', new Expression("'abc' AS [[name]]")],
            ['name' => 'abc'],
        ];
    }

    #[DataProvider('dataTypecastingWithEqualColumnNames')]
    public function testTypecastingWithEqualColumnNames(array $columns, array $expected): void
    {
        $db = $this->getSharedConnection();
        $this->loadFixture();

        $query = (new Query($db))
            ->select($columns)
            ->from('customer')
            ->where(['id' => 1])
            ->withTypecasting();

        $this->assertSame($expected, $query->one());
        $this->assertSame([$expected], $query->all());
        $this->assertSame([$expected], iterator_to_array($query->each()));
    }

    public function testTypecastingDateTimeWithEqualColumnNames(): void
    {
        $db = $this->getSharedConnection();
        $command = $db->createCommand();
        $tableName = 'test_equal_column_names';

        if ($db->getTableSchema($tableName, true) !== null) {
            $command->dropTable($tableName)->execute();
        }

        $command->createTable($tableName, [
            'id' => ColumnBuilder::integer(),
            'created_at' => ColumnBuilder::datetime(),
        ])->execute();
        $command->insert($tableName, ['id' => 1, 'created_at' => '2025-04-19 14:11:35'])->execute();

        // PDO returns the date as a string.
        $date = new DateTimeImmutable('2025-04-19 14:11:35', new DateTimeZone('UTC'));
        $query = (new Query($db))->from($tableName)->withTypecasting();

        foreach ([
            [['id as value', 'created_at as value'], ['value' => $date]],
            [["$tableName.id", 'id', 'created_at'], ['id' => 1, 'created_at' => $date]],
        ] as [$columns, $expected]) {
            $query->select($columns);

            $this->assertEquals($expected, $query->one());
            $this->assertEquals([$expected], $query->all());
            $this->assertEquals([$expected], iterator_to_array($query->each()));
        }

        $command->dropTable($tableName)->execute();
    }
}
