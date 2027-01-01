<?php

declare(strict_types=1);

namespace Yiisoft\Db\Schema;

use InvalidArgumentException;
use Yiisoft\Db\Expression\ExpressionInterface;
use Yiisoft\Db\Command\AbstractCommand;
use Yiisoft\Db\QueryBuilder\AbstractQueryBuilder;

use function addcslashes;
use function array_map;
use function array_slice;
use function explode;
use function implode;
use function is_string;
use function preg_match;
use function preg_replace_callback;
use function str_contains;
use function strcspn;
use function strlen;
use function str_replace;
use function str_starts_with;
use function strrpos;
use function substr;

/**
 * The Quoter is a class that's used to quote table and column names for use in SQL statements.
 *
 * It provides a set of methods for quoting different types of names, such as table names, column names, and schema
 * names.
 *
 * The Quoter class is used by {@see AbstractQueryBuilder} to quote names.
 *
 * It's also used by {@see AbstractCommand} to quote names in SQL statements before passing them to
 * database servers.
 */
class Quoter implements QuoterInterface, IdentifierQuoterInterface
{
    public function __construct(
        /** @var string[]|string */
        private readonly array|string $columnQuoteCharacter,
        /** @var string[]|string */
        private readonly array|string $tableQuoteCharacter,
        private string $tablePrefix = '',
    ) {}

    public function cleanUpTableNames(array $tableNames): array
    {
        $cleanedUpTableNames = [];
        $pattern = <<<PATTERN
        ~^\s*((?:['"`\[]|{{).*?(?:['"`\]]|}})|\(.*?\)|.*?)(?:\s+(?:as\s+)?((?:['"`\[]|{{).*?(?:['"`\]]|}})|.*?))?\s*$~iux
        PATTERN;

        /** @var array<array-key, ExpressionInterface|string> $tableNames */
        foreach ($tableNames as $alias => $tableName) {
            if (is_string($tableName) && !is_string($alias)) {
                if (preg_match($pattern, $tableName, $matches)) {
                    if (isset($matches[2])) {
                        [, $tableName, $alias] = $matches;
                    } else {
                        $tableName = $alias = $matches[1];
                    }
                }
            }

            if (!is_string($alias)) {
                throw new InvalidArgumentException(
                    'To use Expression in from() method, pass it in array format with alias.',
                );
            }

            if (is_string($tableName)) {
                $cleanedUpTableNames[$this->ensureNameQuoted($alias)] = $this->ensureNameQuoted($tableName);
            } elseif ($tableName instanceof ExpressionInterface) {
                $cleanedUpTableNames[$this->ensureNameQuoted($alias)] = $tableName;
            } else {
                throw new InvalidArgumentException(
                    'Use ExpressionInterface without cast to string as object of tableName',
                );
            }
        }

        return $cleanedUpTableNames;
    }

    public function getRawTableName(string $name): string
    {
        if (str_contains($name, '{{')) {
            /** @var string $name */
            $name = preg_replace('/{{(.*?)}}/', '\1', $name);

            return str_replace('%', $this->tablePrefix, $name);
        }

        return $name;
    }

    /** @return array{schemaName?: string, name: string} */
    public function getTableNameParts(string $name): array
    {
        $parts = array_reverse(array_slice(explode('.', $name), -2, 2));
        /** @var string[] */
        $parts = array_map($this->unquoteSimpleTableName(...), $parts);

        if (!isset($parts[1])) {
            return ['name' => $parts[0]];
        }

        return [
            'schemaName' => $parts[1],
            'name' => $parts[0],
        ];
    }

    public function ensureNameQuoted(string $name): string
    {
        $name = str_replace(["'", '"', '`', '[', ']'], '', $name);

        if (empty($name) || str_starts_with($name, '{{')) {
            return $name;
        }

        return '{{' . $name . '}}';
    }

    public function ensureColumnName(string $name): string
    {
        if (($pos = strrpos($name, '.')) !== false) {
            $name = substr($name, $pos + 1);
        }

        /** @var string */
        return preg_replace('|^\[\[([\w\- ]+)]]$|', '\1', $name);
    }

    public function quoteColumnName(string $name): string
    {
        if (str_contains($name, '(') || str_contains($name, '[[')) {
            return $name;
        }

        if (($pos = strrpos($name, '.')) !== false) {
            $prefix = $this->quoteTableName(substr($name, 0, $pos)) . '.';
            $name = substr($name, $pos + 1);
        } else {
            $prefix = '';
        }

        if (str_contains($name, '{{')) {
            return $name;
        }

        return $prefix . $this->quoteSimpleColumnName($name);
    }

    public function quoteIdentifier(string $part, string ...$parts): string
    {
        if (is_string($this->columnQuoteCharacter)) {
            $startingCharacter = $endingCharacter = $this->columnQuoteCharacter;
        } else {
            [$startingCharacter, $endingCharacter] = $this->columnQuoteCharacter;
        }

        $escapedEndingCharacter = $endingCharacter . $endingCharacter;

        return implode(
            '.',
            array_map(
                static fn(string $name): string => $startingCharacter
                    . str_replace($endingCharacter, $escapedEndingCharacter, $name)
                    . $endingCharacter,
                [$part, ...$parts],
            ),
        );
    }

    public function quoteSimpleColumnName(string $name): string
    {
        if ($name === '' || $name === '*') {
            return $name;
        }

        return $this->quoteSimpleName($name, $this->columnQuoteCharacter);
    }

    public function quoteSimpleTableName(string $name): string
    {
        return $this->quoteSimpleName($name, $this->tableQuoteCharacter);
    }

    public function quoteSql(string $sql): string
    {
        /** @var string */
        return preg_replace_callback(
            '/{{(%?[\w\-. ]+)%?}}|\\[\\[([\w\-. ]+)]]/',
            function ($matches): string {
                if (isset($matches[2])) {
                    return $this->quoteSimpleColumnName($matches[2]);
                }

                return str_replace('%', $this->tablePrefix, $this->quoteSimpleTableName($matches[1]));
            },
            $sql,
        );
    }

    public function quoteTableName(string $name): string
    {
        if ($name[0] === '(' || str_contains($name, '{{')) {
            return $name;
        }

        if (!str_contains($name, '.')) {
            return $this->quoteSimpleTableName($name);
        }

        $parts = $this->getTableNameParts($name);

        foreach ($parts as &$part) {
            $part = $this->quoteSimpleTableName($part);
        }

        return implode('.', $parts);
    }

    public function quoteValue(string $value): string
    {
        return "'" . str_replace("'", "''", addcslashes($value, "\000\032")) . "'";
    }

    public function setTablePrefix(string $value): void
    {
        $this->tablePrefix = $value;
    }

    public function unquoteSimpleColumnName(string $name): string
    {
        return $this->unquoteSimpleName($name, $this->columnQuoteCharacter);
    }

    public function unquoteSimpleTableName(string $name): string
    {
        return $this->unquoteSimpleName($name, $this->tableQuoteCharacter);
    }

    /**
     * @param string[]|string $quoteCharacter
     */
    private function quoteSimpleName(string $name, array|string $quoteCharacter): string
    {
        if (is_string($quoteCharacter)) {
            $startingCharacter = $endingCharacter = $quoteCharacter;
        } else {
            [$startingCharacter, $endingCharacter] = $quoteCharacter;
        }

        if ($this->isQuotedSimpleName($name, $startingCharacter, $endingCharacter)) {
            return $name;
        }

        return $startingCharacter
            . str_replace($endingCharacter, $endingCharacter . $endingCharacter, $name)
            . $endingCharacter;
    }

    /**
     * @param string[]|string $quoteCharacter
     */
    private function unquoteSimpleName(string $name, array|string $quoteCharacter): string
    {
        if (is_string($quoteCharacter)) {
            $startingCharacter = $endingCharacter = $quoteCharacter;
        } else {
            [$startingCharacter, $endingCharacter] = $quoteCharacter;
        }

        if (!$this->isQuotedSimpleName($name, $startingCharacter, $endingCharacter)) {
            return $name;
        }

        return str_replace($endingCharacter . $endingCharacter, $endingCharacter, substr($name, 1, -1));
    }

    private function isQuotedSimpleName(string $name, string $startingCharacter, string $endingCharacter): bool
    {
        $length = strlen($name);

        if (
            $length < 2
            || $name[0] !== $startingCharacter
            || $name[-1] !== $endingCharacter
        ) {
            return false;
        }

        $offset = 1;
        $last = $length - 2;

        while ($offset <= $last) {
            $offset += strcspn($name, $endingCharacter, $offset, -1);

            if ($offset > $last) {
                return true;
            }

            if ($offset === $last || $name[$offset + 1] !== $endingCharacter) {
                return false;
            }

            $offset += 2;
        }

        return true;
    }
}
