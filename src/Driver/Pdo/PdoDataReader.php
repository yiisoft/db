<?php

declare(strict_types=1);

namespace Yiisoft\Db\Driver\Pdo;

use Closure;
use Countable;
use Iterator;
use PDO;
use PDOStatement;
use Yiisoft\Db\Exception\InvalidCallException;
use Yiisoft\Db\Query\DataReaderInterface;
use Yiisoft\Db\Query\QueryInterface;
use Yiisoft\Db\Schema\Column\ColumnInterface;
use Yiisoft\Db\Command\AbstractCommand;

use function is_string;

/**
 * Provides an abstract way to read data from a database.
 *
 * A data reader is an object that can be used to read a forward-only stream of rows from a database.
 *
 * It's typically used in combination with a command object, such as a {@see AbstractCommand},
 * to execute a SELECT statement and read the results.
 *
 * The class provides methods for accessing the data returned by the query.
 *
 * @phpstan-import-type IndexBy from QueryInterface
 * @phpstan-import-type ResultCallbackOne from QueryInterface
 */
final class PdoDataReader implements DataReaderInterface
{
    /** @var IndexBy|null $indexBy */
    private Closure|string|null $indexBy = null;
    private int $index = 0;
    /** @var ResultCallbackOne|null $resultCallback */
    private ?Closure $resultCallback = null;
    /** @var array<string,mixed>|false */
    private array|false $row;
    /** @var array<string,ColumnInterface> */
    private array $typecastColumns = [];

    /**
     * @param PDOStatement $statement The PDO statement object that contains the result of the query.
     */
    public function __construct(private readonly PDOStatement $statement)
    {
        /** @var array<string,mixed>|false */ // @phpstan-ignore varTag.noVariable
        $this->row = $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function __destruct()
    {
        $this->statement->closeCursor();
    }

    /**
     * Returns the number of rows in the result set.
     *
     * This method is required by the interface {@see Countable}.
     *
     * Note, most DBMS mayn't give a meaningful count. In this case, use "SELECT COUNT(*) FROM tableName" to obtain the
     * number of rows.
     */
    public function count(): int
    {
        return $this->statement->rowCount();
    }

    /**
     * Resets the iterator to the initial state.
     *
     * This method is required by the interface {@see Iterator}.
     *
     * @throws InvalidCallException If the data reader isn't at the beginning.
     */
    public function rewind(): void
    {
        if ($this->index === 0) {
            return;
        }

        throw new InvalidCallException('DataReader cannot rewind. It is a forward-only reader.');
    }

    public function key(): int|string|null
    {
        if ($this->indexBy === null) {
            return $this->index;
        }

        if ($this->row === false) {
            return null;
        }

        if (is_string($this->indexBy)) {
            return (string) $this->row[$this->indexBy]; // @phpstan-ignore cast.string
        }

        return ($this->indexBy)($this->row);
    }

    public function current(): array|object|false
    {
        $row = $this->row;

        if ($row === false) {
            return false;
        }

        if (!empty($this->typecastColumns)) {
            foreach ($this->typecastColumns as $key => $column) {
                $row[$key] = $column->phpTypecast($row[$key]);
            }
        }

        if ($this->resultCallback === null) {
            return $row;
        }

        return ($this->resultCallback)($row);
    }

    /**
     * Moves the internal pointer to the next row.
     *
     * This method is required by the interface {@see Iterator}.
     */
    public function next(): void
    {
        /** @var array<string,mixed>|false */ // @phpstan-ignore varTag.noVariable
        $this->row = $this->statement->fetch(PDO::FETCH_ASSOC);
        $this->index++;
    }

    /**
     * Returns whether there is a row of data at current position.
     *
     * This method is required by the interface {@see Iterator}.
     */
    public function valid(): bool
    {
        return $this->row !== false;
    }

    public function indexBy(Closure|string|null $indexBy): static
    {
        $this->indexBy = $indexBy;
        return $this;
    }

    public function resultCallback(?Closure $resultCallback): static
    {
        $this->resultCallback = $resultCallback;
        return $this;
    }

    public function typecastColumns(array $typecastColumns): static
    {
        $this->typecastColumns = $typecastColumns;
        return $this;
    }
}
