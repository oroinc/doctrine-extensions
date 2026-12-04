<?php
declare(strict_types=1);

namespace Oro\ORM\Query\AST\Platform\Functions\Sqlite;

use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\SqlWalker;
use Oro\ORM\Query\AST\Functions\Cast as DqlFunction;
use Oro\ORM\Query\AST\Platform\Functions\PlatformFunctionNode;

class Cast extends PlatformFunctionNode
{
    public function getSql(SqlWalker $sqlWalker): string
    {
        /** @var Node $value */
        $value = $this->parameters[DqlFunction::PARAMETER_KEY];
        [$type, $arguments] = DqlFunction::splitType($this->parameters[DqlFunction::TYPE_KEY]);

        $expression = $this->getExpressionValue($value, $sqlWalker);

        // SQLite has no date, time or JSON storage types, CAST to them would only apply a numeric affinity.
        if (\in_array($type, ['date', 'time', 'datetime'], true)) {
            return $type . '(' . $expression . ')';
        }

        if ($type === 'json' || $type === 'jsonb') {
            return 'json(' . $expression . ')';
        }

        if ($type === 'bool' || $type === 'boolean') {
            return 'CAST(' . $expression . ' AS integer) <> 0';
        }

        if ($type === 'binary') {
            // A BLOB never equals a TEXT value, so compare the text byte by byte instead.
            return 'CAST(' . $expression . ' AS text) COLLATE BINARY';
        }

        if (\in_array($type, ['char', 'string', 'text', 'uuid'], true)) {
            // SQLite ignores the length of a type, so it is applied with substr().
            if ($type === 'char') {
                $arguments = $arguments ?: ['1'];
            }
            $expression = 'CAST(' . $expression . ' AS text)';

            return $arguments ? 'substr(' . $expression . ', 1, ' . $arguments[0] . ')' : $expression;
        }

        if ($type === 'int' || $type === 'bigint') {
            $type = 'integer';
        }

        if ($arguments) {
            $type .= '(' . \implode(', ', $arguments) . ')';
        }

        return 'CAST(' . $expression . ' AS ' . $type . ')';
    }
}
