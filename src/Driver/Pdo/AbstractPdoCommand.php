<?php

declare(strict_types=1);

namespace Yiisoft\Db\Driver\Pdo;

use InvalidArgumentException;
use PDO;
use PDOException;
use PDOStatement;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\LogLevel;
use Throwable;
use Yiisoft\Db\Command\AbstractCommand;
use Yiisoft\Db\Expression\Value\Param;
use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Exception\ConvertException;
use Yiisoft\Db\Exception\Exception;
use Yiisoft\Db\Exception\NotSupportedException;
use Yiisoft\Db\Profiler\Context\CommandContext;
use Yiisoft\Db\Profiler\ProfilerAwareInterface;
use Yiisoft\Db\Profiler\ProfilerAwareTrait;
use Yiisoft\Db\QueryBuilder\QueryBuilderInterface;
use Yiisoft\Db\Schema\Column\ColumnInterface;

use function array_filter;
use function array_map;

/**
 * Represents a database command that can be executed using a PDO (PHP Data Object) database connection.
 *
 * It's an abstract class that provides a common interface for building and executing various types of statements
 * such as {@see cancel()}, {@see execute()}, {@see insert()}, {@see update()}, {@see delete()}, etc., using a PDO
 * connection.
 *
 * It also provides methods for binding parameter values and retrieving query results.
 */
abstract class AbstractPdoCommand extends AbstractCommand implements PdoCommandInterface, LoggerAwareInterface, ProfilerAwareInterface
{
    use LoggerAwareTrait;
    use ProfilerAwareTrait;

    /**
     * @var PdoConnectionInterface
     */
    protected readonly ConnectionInterface $db;

    /**
     * @var PDOStatement|null Represents a prepared statement and, after the statement is executed, an associated
     * result set.
     *
     * @link https://www.php.net/manual/en/class.pdostatement.php
     */
    protected ?PDOStatement $pdoStatement = null;

    /**
     * @param PdoConnectionInterface $db The PDO database connection to use.
     */
    public function __construct(PdoConnectionInterface $db)
    {
        parent::__construct($db);
    }

    /**
     * This method mainly sets {@see PDOStatement} to be `null`.
     */
    public function cancel(): void
    {
        $this->pdoStatement = null;
    }

    public function getPdoStatement(): ?PDOStatement
    {
        return $this->pdoStatement;
    }

    public function bindParam(
        int|string $name,
        mixed &$value,
        ?int $dataType = null,
        ?int $length = null,
        mixed $driverOptions = null,
    ): static {
        $this->prepare();

        $dataType ??= $this->db->getSchema()->getDataType($value);

        if ($length === null) {
            $this->pdoStatement?->bindParam($name, $value, $dataType);
        } elseif ($driverOptions === null) {
            $this->pdoStatement?->bindParam($name, $value, $dataType, $length);
        } else {
            $this->pdoStatement?->bindParam($name, $value, $dataType, $length, $driverOptions);
        }

        return $this;
    }

    public function bindValue(int|string $name, mixed $value, ?int $dataType = null): static
    {
        $dataType ??= $this->db->getSchema()->getDataType($value);

        $this->params[$name] = new Param($value, $dataType);

        return $this;
    }

    public function bindValues(array $values): static
    {
        if (empty($values)) {
            return $this;
        }

        /**
         * @var array<string, int>|Param|int $value
         */
        foreach ($values as $name => $value) {
            if ($value instanceof Param) {
                $this->params[$name] = $value;
            } else {
                $type = $this->db->getSchema()->getDataType($value);
                $this->params[$name] = new Param($value, $type);
            }
        }

        return $this;
    }

    public function prepare(?bool $forRead = null): void
    {
        if (isset($this->pdoStatement)) {
            $this->bindPendingParams();

            return;
        }

        $sql = $this->getSql();

        /**
         * If SQL is empty, there will be {@see \ValueError} on prepare pdoStatement.
         *
         * @link https://php.watch/versions/8.0/ValueError
         */
        if ($sql === '') {
            return;
        }

        $pdo = $this->db->getActivePdo();

        try {
            $this->pdoStatement = $pdo->prepare($sql);
            $this->bindPendingParams();
        } catch (PDOException $e) {
            $message = $e->getMessage() . "\nFailed to prepare SQL: $sql";
            $errorInfo = $e->errorInfo ?? null;

            throw new Exception($message, $errorInfo, $e);
        }
    }

    /**
     * Binds pending parameters registered via {@see bindValue()} and {@see bindValues()}.
     *
     * Note that this method requires an active {@see PDOStatement}.
     */
    protected function bindPendingParams(): void
    {
        foreach ($this->params as $name => $value) {
            $this->pdoStatement?->bindValue($name, $value->value, $value->type);
        }
    }

    protected function getQueryBuilder(): QueryBuilderInterface
    {
        return $this->db->getQueryBuilder()->withTypecasting($this->dbTypecasting);
    }

    /**
     * @throws NotSupportedException
     */
    protected function getQueryMode(int $queryMode): string
    {
        return match ($queryMode) {
            self::QUERY_MODE_EXECUTE => 'execute',
            self::QUERY_MODE_ROW => 'queryOne',
            self::QUERY_MODE_ALL => 'queryAll',
            self::QUERY_MODE_COLUMN => 'queryColumn',
            self::QUERY_MODE_CURSOR => 'query',
            self::QUERY_MODE_SCALAR => 'queryScalar',
            self::QUERY_MODE_ROW | self::QUERY_MODE_EXECUTE => 'insertReturningPks',
            default => throw new NotSupportedException("Query mode '$queryMode' is not supported."),
        };
    }

    /**
     * A wrapper around {@see pdoStatementExecute()} to support transactions and retry handlers.
     *
     * @throws Exception
     */
    protected function internalExecute(): void
    {
        for ($attempt = 0; ; ++$attempt) {
            try {
                $this->pdoStatementExecute();
                break;
            } catch (PDOException $e) {
                $rawSql ??= $this->getRawSql();
                $e = (new ConvertException($e, $rawSql))->run();

                if ($this->retryHandler === null || !($this->retryHandler)($e, $attempt)) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Executes a prepared statement.
     *
     * @throws PDOException
     */
    protected function pdoStatementExecute(): void
    {
        $this->pdoStatement?->execute();
    }

    /**
     * @throws InvalidArgumentException
     */
    protected function internalGetQueryResult(int $queryMode): mixed
    {
        if ($queryMode === self::QUERY_MODE_CURSOR) {
            $dataReader = new PdoDataReader($this->pdoStatement); // @phpstan-ignore argument.type

            if ($this->phpTypecasting && $dataReader->valid()) {
                $dataReader->typecastColumns($this->getResultColumns());
            }

            return $dataReader;
        }

        if ($queryMode === self::QUERY_MODE_EXECUTE) {
            return $this->pdoStatement?->rowCount() ?? 0;
        }

        if ($this->is($queryMode, self::QUERY_MODE_ROW)) {
            /** @var array<string,mixed>|false $result */
            $result = $this->pdoStatement?->fetch(PDO::FETCH_ASSOC);

            if ($this->phpTypecasting && $result !== false) {
                $result = $this->phpTypecastRows([$result])[0];
            }
        } elseif ($this->is($queryMode, self::QUERY_MODE_SCALAR)) {
            $result = $this->pdoStatement?->fetchColumn();

            if (
                $this->phpTypecasting
                && $result !== false
                && ($column = $this->getFirstResultColumn()) !== null
            ) {
                $result = $column->phpTypecast($result);
            }
        } elseif ($this->is($queryMode, self::QUERY_MODE_COLUMN)) {
            $result = $this->pdoStatement?->fetchAll(PDO::FETCH_COLUMN);

            if (
                $this->phpTypecasting
                && !empty($result)
                && ($column = $this->getFirstResultColumn()) !== null
            ) {
                $result = array_map($column->phpTypecast(...), $result);
            }
        } elseif ($this->is($queryMode, self::QUERY_MODE_ALL)) {
            $result = $this->pdoStatement?->fetchAll(PDO::FETCH_ASSOC);
            /** @var array<array<string, mixed>> $result */
            if ($this->phpTypecasting && !empty($result)) {
                $result = $this->phpTypecastRows($result);
            }
        } else {
            throw new InvalidArgumentException("Unknown query mode '$queryMode'");
        }

        $this->pdoStatement?->closeCursor();

        return $result;
    }

    protected function queryInternal(int $queryMode): mixed
    {
        $logCategory = self::class . '::' . $this->getQueryMode($queryMode);

        $this->logger?->log(LogLevel::INFO, $rawSql = $this->getRawSql(), [$logCategory, 'type' => LogType::QUERY]);

        $queryContext = new CommandContext(__METHOD__, $logCategory, $this->getSql(), $this->getParams());

        $this->profiler?->begin($rawSql ??= $this->getRawSql(), $queryContext);

        try {
            $result = parent::queryInternal($queryMode);
        } catch (Throwable $e) {
            $this->profiler?->end($rawSql, $queryContext->setException($e)); // @phpstan-ignore variable.undefined
            throw $e;
        }
        $this->profiler?->end($rawSql, $queryContext); // @phpstan-ignore variable.undefined

        return $result;
    }

    /**
     * Returns the first column instance from the query result, or `null` if the column type cannot be determined.
     */
    private function getFirstResultColumn(): ?ColumnInterface
    {
        $metadata = $this->pdoStatement?->getColumnMeta(0);

        if (empty($metadata)) {
            return null;
        }

        return $this->db->getSchema()->getResultColumn($metadata);
    }

    /**
     * Returns column instances from the query result indexed by column name.
     *
     * If several columns have the same name, the last one is used, as {@see PDO::FETCH_ASSOC} does with values.
     * Columns whose type cannot be determined are omitted.
     *
     * @return array<string, ColumnInterface>
     */
    private function getResultColumns(): array
    {
        $pdoStatement = $this->pdoStatement;

        if ($pdoStatement === null) {
            return [];
        }

        $columns = [];
        $schema = $this->db->getSchema();
        $count = $pdoStatement->columnCount();

        for ($i = 0; $i < $count; ++$i) {
            $metadata = $pdoStatement->getColumnMeta($i);

            if (!empty($metadata)) {
                $columns[$metadata['name']] = $schema->getResultColumn($metadata);
            }
        }

        return array_filter($columns);
    }

    /**
     * Typecasts rows from the query result to PHP types according to the column types.
     *
     * @param array<array<string,mixed>> $rows
     *
     * @return array<array<string, mixed>>
     */
    private function phpTypecastRows(array $rows): array
    {
        $columns = $this->getResultColumns();

        if (empty($columns)) {
            return $rows;
        }

        foreach ($rows as &$row) {
            foreach ($columns as $key => $column) {
                $row[$key] = $column->phpTypecast($row[$key]);
            }
        }

        return $rows;
    }
}
