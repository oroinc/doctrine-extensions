<?php
declare(strict_types=1);

namespace Oro\ORM\Query\AST\Platform\Functions\Sqlite;

use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\SqlWalker;
use Oro\ORM\Query\AST\Functions\DateTime\ConvertTz as BaseFunction;
use Oro\ORM\Query\AST\Platform\Functions\PlatformFunctionNode;

class ConvertTz extends PlatformFunctionNode
{
    public function getSql(SqlWalker $sqlWalker): string
    {
        /** @var Node $value */
        $value = $this->parameters[BaseFunction::VALUE_KEY];
        /** @var Node $fromTz */
        $fromTz = $this->parameters[BaseFunction::FROM_TZ_KEY];
        /** @var Node $toTz */
        $toTz = $this->parameters[BaseFunction::TO_TZ_KEY];

        // The source offset as suffix normalizes to UTC, the target offset as modifier shifts from there.
        return 'datetime('
            . $this->getExpressionValue($value, $sqlWalker)
            . ' || '
            . $this->getExpressionValue($fromTz, $sqlWalker)
            . ', '
            . $this->getExpressionValue($toTz, $sqlWalker)
        . ')';
    }
}
