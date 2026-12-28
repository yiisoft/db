<?php

declare(strict_types=1);

namespace Yiisoft\Db\Syntax;

use function explode;
use function preg_match;
use function preg_match_all;
use function preg_replace;
use function str_replace;
use function strcasecmp;
use function strlen;
use function strtolower;
use function substr;
use function substr_count;
use function trim;

/**
 * Parses column definition string. For example, `string(255)` or `int unsigned`.
 *
 * @phpstan-type ExtraInfo = array{
 *     check?: string,
 *     collation?: string,
 *     comment?: string,
 *     defaultValueRaw?: string|null,
 *     extra?: string,
 *     notNull?: bool,
 *     unique?: bool,
 *     unsigned?: bool
 * }
 */
class ColumnDefinitionParser
{
    /**
     * Parses column definition string.
     *
     * @param string $definition The column definition string. For example, `string(255)` or `int unsigned`.
     *
     * @return array{
     *     check?: string,
     *     collation?: string,
     *     comment?: string,
     *     defaultValueRaw?: string|null,
     *     dimension?: positive-int,
     *     extra?: string,
     *     notNull?: bool,
     *     scale?: int,
     *     size?: int,
     *     type: lowercase-string,
     *     unique?: bool,
     *     unsigned?: bool,
     *     values?: list<string>,
     * } The column information.
     */
    public function parse(string $definition): array
    {
        preg_match("/^(\w*)(?:\(((?:'[^']*'|[^)])+)\))?(\[[\d\[\]]*\])?\s*/", $definition, $matches);
        /** @var non-empty-list{0: string, 1: string, 2?: string, 3?: non-falsy-string} $matches */
        $type = strtolower($matches[1]);
        $info = ['type' => $type];

        if (isset($matches[2]) && $matches[2] !== '') {
            if ($type === 'enum') {
                $info += $this->enumInfo($matches[2]);
            } else {
                $info += $this->sizeInfo($matches[2]);
            }
        }

        if (isset($matches[3])) {
            $info['dimension'] = substr_count($matches[3], '[');
        }

        $extra = substr($definition, strlen($matches[0]));

        /** @var array{check?: string, collation?: string, comment?: string, defaultValueRaw?: string|null, dimension?: positive-int, extra?: string, notNull?: bool, scale?: int, size?: int, type: lowercase-string, unique?: bool, unsigned?: bool, values?: list<string>} $info */
        return $info + $this->extraInfo($extra);
    }

    /**
     * @return array{values: list<string>}
     */
    protected function enumInfo(string $values): array
    {
        preg_match_all("/'((?:''|[^'])*)'/", $values, $matches);

        $values = array_map(
            static fn(string $value): string => str_replace("''", "'", $value),
            $matches[1],
        );

        return ['values' => $values];
    }

    /**
     * @return ExtraInfo
     */
    protected function extraInfo(string $extra): array
    {
        if (empty($extra)) {
            return [];
        }

        $info = [];
        $bracketsPattern = '(\(((?>[^()]+)|(?-2))*\))';
        $defaultPattern = "/\\s*\\bDEFAULT\\s+('(?:[^']|'')*'|\"(?:[^\"]|\"\")*\"|[^(\\s]*$bracketsPattern?\\S*)/i";

        $extra = $this->parseStringValue($extra, $defaultPattern, 'defaultValueRaw', $info);
        $extra = $this->parseStringValue($extra, "/\\s*\\bCOMMENT\\s+'((?:[^']|'')*)'/i", 'comment', $info);
        $extra = $this->parseStringValue($extra, "/\\s*\\bCHECK\\s+$bracketsPattern/i", 'check', $info);
        $extra = $this->parseStringValue($extra, '/\s*\bCOLLATE\s+(\S+)/i', 'collation', $info);
        $extra = $this->parseBoolValue($extra, '/\s*\bUNSIGNED\b/i', 'unsigned', $info);
        $extra = $this->parseBoolValue($extra, '/\s*\bUNIQUE\b/i', 'unique', $info);
        $extra = $this->parseBoolValue($extra, '/\s*\bNOT\s+NULL\b/i', 'notNull', $info);

        /** @var ExtraInfo $info */
        if (isset($info['defaultValueRaw']) && strcasecmp($info['defaultValueRaw'], 'NULL') === 0) {
            $info['defaultValueRaw'] = null;
        }

        if (empty($info['notNull'])) {
            $extra = $this->parseBoolValue($extra, '/\s*\bNULL\b/i', 'notNull', $info);

            if (!empty($info['notNull'])) {
                $info['notNull'] = false;
            }
        }

        /** @var ExtraInfo $info */
        if (!empty($info['comment'])) {
            $info['comment'] = str_replace("''", "'", $info['comment']);
        }

        if (!empty($info['check'])) {
            $info['check'] = substr($info['check'], 1, -1);
        }

        if (!empty($extra)) {
            $info['extra'] = $extra;
        }

        return $info;
    }

    /**
     * @param string $extra
     * @param non-empty-string $pattern
     * @param string $name
     * @param mixed[] $info
     */
    protected function parseStringValue(string $extra, string $pattern, string $name, array &$info): string
    {
        if (!empty($extra) && preg_match($pattern, $extra, $matches) === 1) {
            $info[$name] = $matches[1];
            return trim(str_replace($matches[0], '', $extra));
        }

        return $extra;
    }

    /**
     * @param string $extra
     * @param non-empty-string $pattern
     * @param string $name
     * @param mixed[] $info
     */
    protected function parseBoolValue(string $extra, string $pattern, string $name, array &$info): string
    {
        if (empty($extra)) {
            return '';
        }

        $extra = trim(preg_replace($pattern, '', $extra, 1, $count)); // @phpstan-ignore argument.type

        if ($count > 0) {
            $info[$name] = true;
        }

        return $extra;
    }

    /**
     * @return array{size: int, scale?: int}
     */
    protected function sizeInfo(string $size): array
    {
        $values = explode(',', $size);

        $info = [
            'size' => (int) $values[0],
        ];

        if (isset($values[1])) {
            $info['scale'] = (int) $values[1];
        }

        return $info;
    }
}
