<?php

declare(strict_types=1);

namespace Yiisoft\Db\Debug;

use Closure;
use Throwable;
use Yiisoft\Db\Command\CommandInterface;
use Yiisoft\Db\Expression\ExpressionInterface;
use Yiisoft\Db\Query\DataReaderInterface;
use Yiisoft\Db\Query\QueryInterface;
use Yiisoft\Db\Schema\Column\ColumnInterface;

use function count;
use function func_get_args;

final class CommandInterfaceProxy implements CommandInterface
{
    public function __construct(
        private CommandInterface $decorated,
        private DatabaseCollector $collector,
    ) {}

    public function addCheck(string $table, string $name, string $expression): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function addColumn(string $table, string $column, ColumnInterface|string $type): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function addCommentOnColumn(string $table, string $column, string $comment): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function addCommentOnTable(string $table, string $comment): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function addDefaultValue(string $table, string $name, string $column, mixed $value): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function addForeignKey(
        string $table,
        string $name,
        array|string $columns,
        string $referenceTable,
        array|string $referenceColumns,
        ?string $delete = null,
        ?string $update = null,
    ): static {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function addPrimaryKey(string $table, string $name, array|string $columns): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function addUnique(string $table, string $name, array|string $columns): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function alterColumn(string $table, string $column, ColumnInterface|string $type): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function insertBatch(string $table, iterable $rows, array $columns = []): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function bindParam(
        int|string $name,
        mixed &$value,
        ?int $dataType = null,
        ?int $length = null,
        mixed $driverOptions = null,
    ): static {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function bindValue(int|string $name, mixed $value, ?int $dataType = null): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function bindValues(array $values): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function cancel(): void
    {
        $this->decorated->{__FUNCTION__}(...func_get_args());
    }

    public function checkIntegrity(string $schema, string $table, bool $check = true): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function createIndex(
        string $table,
        string $name,
        array|string $columns,
        ?string $indexType = null,
        ?string $indexMethod = null,
    ): static {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function createTable(string $table, array $columns, ?string $options = null): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function createView(string $viewName, QueryInterface|string $subQuery): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function delete(string $table, array|string $condition = '', array $params = []): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function dropCheck(string $table, string $name): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function dropColumn(string $table, string $column): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function dropCommentFromColumn(string $table, string $column): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function dropCommentFromTable(string $table): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function dropDefaultValue(string $table, string $name): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function dropForeignKey(string $table, string $name): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function dropIndex(string $table, string $name): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function dropPrimaryKey(string $table, string $name): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function dropTable(string $table, bool $ifExists = false, bool $cascade = false): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function dropUnique(string $table, string $name): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function dropView(string $viewName): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function execute(): int
    {
        /** @var array{function: string, file: string, line: int} $callStack */
        [$callStack] = debug_backtrace();

        $id = random_bytes(36);
        $this->collectQueryStart($id, $callStack['file'] . ':' . $callStack['line']);
        try {
            $result = $this->decorated->execute();
        } catch (Throwable $e) {
            $this->collectQueryError($id, $e);
            throw $e;
        }
        $this->collectQueryEnd($id, $result);
        return $result;
    }

    public function getParams(bool $asValues = true): array
    {
        return $this->decorated->getParams($asValues);
    }

    public function getRawSql(): string
    {
        return $this->decorated->getRawSql();
    }

    public function getSql(): string
    {
        return $this->decorated->getSql();
    }

    public function insert(string $table, array|QueryInterface $columns): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function insertReturningPks(string $table, array|QueryInterface $columns): array
    {
        /** @var array<string, mixed> */
        return $this->decorated->{__FUNCTION__}(...func_get_args()); // @phpstan-ignore argument.type
    }

    public function prepare(?bool $forRead = null): void
    {
        $this->decorated->{__FUNCTION__}(...func_get_args()); // @phpstan-ignore argument.type
    }

    public function query(): DataReaderInterface
    {
        /** @var array{function: string, file: string, line: int} $callStack */
        [$callStack] = debug_backtrace();

        $id = random_bytes(36);
        $this->collectQueryStart($id, $callStack['file'] . ':' . $callStack['line']);
        try {
            $result = $this->decorated->query();
        } catch (Throwable $e) {
            $this->collectQueryError($id, $e);
            throw $e;
        }
        $rowsNumber = $result->count();
        $this->collectQueryEnd($id, $rowsNumber);
        return $result;
    }

    public function queryAll(): array
    {
        /** @var array{function: string, file: string, line: int} $callStack */
        [$callStack] = debug_backtrace();

        $id = random_bytes(36);
        $this->collectQueryStart($id, $callStack['file'] . ':' . $callStack['line']);
        try {
            $result = $this->decorated->queryAll();
        } catch (Throwable $e) {
            $this->collectQueryError($id, $e);
            throw $e;
        }
        $this->collectQueryEnd($id, count($result));
        return $result;
    }

    public function queryColumn(): array
    {
        /** @var array{function: string, file: string, line: int} $callStack */
        [$callStack] = debug_backtrace();

        $id = random_bytes(36);
        $this->collectQueryStart($id, $callStack['file'] . ':' . $callStack['line']);
        try {
            $result = $this->decorated->queryColumn();
        } catch (Throwable $e) {
            $this->collectQueryError($id, $e);
            throw $e;
        }
        $this->collectQueryEnd($id, count($result));
        return $result;
    }

    public function queryOne(): ?array
    {
        /** @var array{function: string, file: string, line: int} $callStack */
        [$callStack] = debug_backtrace();

        $id = random_bytes(36);
        $this->collectQueryStart($id, $callStack['file'] . ':' . $callStack['line']);
        try {
            $result = $this->decorated->queryOne();
        } catch (Throwable $e) {
            $this->collectQueryError($id, $e);
            throw $e;
        }
        $this->collectQueryEnd($id, $result === null ? 0 : 1);
        return $result;
    }

    public function queryScalar(): bool|string|int|float|null
    {
        /** @var array{function: string, file: string, line: int} $callStack */
        [$callStack] = debug_backtrace();

        $id = random_bytes(36);
        $this->collectQueryStart($id, $callStack['file'] . ':' . $callStack['line']);
        try {
            $result = $this->decorated->queryScalar();
        } catch (Throwable $e) {
            $this->collectQueryError($id, $e);
            throw $e;
        }
        $this->collectQueryEnd($id, $result === null ? 0 : 1);
        return $result;
    }

    public function renameColumn(string $table, string $oldName, string $newName): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function renameTable(string $table, string $newName): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function resetSequence(string $table, int|string|null $value = null): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function setRawSql(string $sql): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function setRetryHandler(?Closure $handler): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function setSql(string $sql): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function truncateTable(string $table): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function update(
        string $table,
        array $columns,
        array|ExpressionInterface|string $condition = '',
        array|ExpressionInterface|string|null $from = null,
        array $params = [],
    ): static {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function upsert(
        string $table,
        array|QueryInterface $insertColumns,
        array|bool $updateColumns = true,
    ): static {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function upsertReturning(
        string $table,
        array|QueryInterface $insertColumns,
        array|bool $updateColumns = true,
        ?array $returnColumns = null,
    ): array {
        /** @var array<string, mixed> */
        return $this->decorated->{__FUNCTION__}(...func_get_args()); // @phpstan-ignore argument.type
    }

    public function upsertReturningPks(
        string $table,
        array|QueryInterface $insertColumns,
        array|bool $updateColumns = true,
    ): array {
        /** @var array<string, mixed> */
        return $this->decorated->{__FUNCTION__}(...func_get_args()); // @phpstan-ignore argument.type
    }

    public function withDbTypecasting(bool $dbTypecasting = true): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function withPhpTypecasting(bool $phpTypecasting = true): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function withTypecasting(bool $typecasting = true): static
    {
        return new self($this->decorated->{__FUNCTION__}(...func_get_args()), $this->collector); // @phpstan-ignore argument.type
    }

    public function showDatabases(): array
    {
        return $this->decorated->showDatabases();
    }

    private function collectQueryStart(string $id, string $line): void
    {
        $this->collector->collectQueryStart(
            id: $id,
            sql: $this->decorated->getSql(),
            rawSql: $this->decorated->getRawSql(),
            params: $this->decorated->getParams(),
            line: $line,
        );
    }

    private function collectQueryError(string $id, Throwable $exception): void
    {
        $this->collector->collectQueryError($id, $exception);
    }

    private function collectQueryEnd(string $id, int $rowsNumber): void
    {
        $this->collector->collectQueryEnd($id, $rowsNumber);
    }
}
