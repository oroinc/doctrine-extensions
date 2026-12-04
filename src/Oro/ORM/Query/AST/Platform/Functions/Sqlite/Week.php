<?php
declare(strict_types=1);

namespace Oro\ORM\Query\AST\Platform\Functions\Sqlite;

use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\SqlWalker;
use Oro\ORM\Query\AST\Functions\SimpleFunction;
use Oro\ORM\Query\AST\Platform\Functions\PlatformFunctionNode;

class Week extends PlatformFunctionNode
{
    public function getSql(SqlWalker $sqlWalker): string
    {
        /** @var Node $expression */
        $expression = $this->parameters[SimpleFunction::PARAMETER_KEY];
        // ISO 8601 week, derived from the Thursday of the week: strftime('%V') requires SQLite 3.46.
        return '(CAST(strftime(\'%j\', date(' . $this->getExpressionValue($expression, $sqlWalker)
            . ', \'-3 days\', \'weekday 4\')) AS INTEGER) - 1) / 7 + 1';
    }
}
