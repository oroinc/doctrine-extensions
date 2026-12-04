<?php
declare(strict_types=1);

namespace Oro\ORM\Query\AST\Platform\Functions\Sqlite;

use Doctrine\ORM\Query\AST\Node;
use Oro\ORM\Query\AST\Functions\String\GroupConcat as Base;
use Doctrine\ORM\Query\SqlWalker;
use Oro\ORM\Query\AST\Platform\Functions\PlatformFunctionNode;

class GroupConcat extends PlatformFunctionNode
{
    public function getSql(SqlWalker $sqlWalker): string
    {
        if (!empty($this->parameters[Base::DISTINCT_KEY])) {
            return $this->getDistinctSql($sqlWalker);
        }

        $result = 'GROUP_CONCAT(' . $this->getFieldsSql($sqlWalker);

        if (isset($this->parameters[Base::SEPARATOR_KEY])) {
            $result .= ', ' . $sqlWalker->walkStringPrimary($this->parameters[Base::SEPARATOR_KEY]);
        }

        return $result . $this->getOrderSql($sqlWalker) . ')';
    }

    /**
     * SQLite allows only one argument for a DISTINCT aggregate, so every value is prefixed with a
     * control character, which marks where the default "," has to be replaced by the custom separator.
     *
     * The SQL parts are built in the order of their appearance to keep the query parameters in order.
     */
    private function getDistinctSql(SqlWalker $sqlWalker): string
    {
        if (!isset($this->parameters[Base::SEPARATOR_KEY])) {
            return 'GROUP_CONCAT(DISTINCT ' . $this->getFieldsSql($sqlWalker) . $this->getOrderSql($sqlWalker) . ')';
        }

        return 'substr(replace(GROUP_CONCAT(DISTINCT char(31) || ' . $this->getFieldsSql($sqlWalker)
            . $this->getOrderSql($sqlWalker)
            . '), \',\' || char(31), ' . $sqlWalker->walkStringPrimary($this->parameters[Base::SEPARATOR_KEY])
            . '), 2)';
    }

    private function getFieldsSql(SqlWalker $sqlWalker): string
    {
        $fields = [];
        /** @var Node[] $pathExpressions */
        $pathExpressions = $this->parameters[Base::PARAMETER_KEY];
        foreach ($pathExpressions as $pathExp) {
            $fields[] = $pathExp->dispatch($sqlWalker);
        }

        return \implode(' || ', $fields);
    }

    private function getOrderSql(SqlWalker $sqlWalker): string
    {
        if (empty($this->parameters[Base::ORDER_KEY])) {
            return '';
        }

        return ' ' . $sqlWalker->walkOrderByClause($this->parameters[Base::ORDER_KEY]);
    }
}
