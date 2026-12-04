<?php
declare(strict_types=1);

namespace Oro\ORM\Query\AST\Platform\Functions\Sqlite;

use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\SqlWalker;
use Oro\ORM\Query\AST\Functions\Numeric\TimestampDiff as BaseFunction;
use Oro\ORM\Query\AST\Platform\Functions\PlatformFunctionNode;

/**
 * Calculated on integers to match MySQL: julianday() is a float and knows milliseconds only.
 *
 * The SQL parts are built in the order of their appearance to keep the query parameters in order.
 */
class Timestampdiff extends PlatformFunctionNode
{
    /** Microseconds per unit */
    private const UNITS = [
        'MICROSECOND' => 1,
        'SECOND' => 1000000,
        'MINUTE' => 60000000,
        'HOUR' => 3600000000,
        'DAY' => 86400000000,
        'WEEK' => 604800000000,
    ];

    /** Months per unit */
    private const MONTH_UNITS = [
        'MONTH' => 1,
        'QUARTER' => 3,
        'YEAR' => 12,
    ];

    public function getSql(SqlWalker $sqlWalker): string
    {
        /** @var string $unit */
        $unit = $this->parameters[BaseFunction::UNIT_KEY];
        /** @var Node $firstDateNode */
        $firstDateNode = $this->parameters[BaseFunction::VAL1_KEY];
        /** @var Node $secondDateNode */
        $secondDateNode = $this->parameters[BaseFunction::VAL2_KEY];

        if (isset(self::MONTH_UNITS[$unit])) {
            $months = $this->getDiffForMonth($firstDateNode, $secondDateNode, $sqlWalker);

            return $this->divide($months, self::MONTH_UNITS[$unit]);
        }

        $microseconds = '(' . $this->getMicroseconds($secondDateNode, $sqlWalker)
            . ' - ' . $this->getMicroseconds($firstDateNode, $sqlWalker) . ')';

        return $this->divide($microseconds, self::UNITS[$unit]);
    }

    /**
     * Integer division, which truncates towards zero.
     */
    protected function divide(string $value, int $divisor): string
    {
        return $divisor === 1 ? $value : \sprintf('%s / %d', $value, $divisor);
    }

    protected function getMicroseconds(Node $dateNode, SqlWalker $sqlWalker): string
    {
        return '(CAST(strftime(\'%s\', ' . $this->getExpressionValue($dateNode, $sqlWalker) . ') AS INTEGER) * 1000000'
            . ' + CAST(' . $this->getFraction($dateNode, $sqlWalker) . ' AS INTEGER))';
    }

    /**
     * The six digits following "YYYY-MM-DD HH:MM:SS."
     */
    protected function getFraction(Node $dateNode, SqlWalker $sqlWalker): string
    {
        return 'substr(substr(' . $this->getExpressionValue($dateNode, $sqlWalker) . ', 21) || \'000000\', 1, 6)';
    }

    /**
     * Number of complete months: a started month is not counted.
     */
    protected function getDiffForMonth(Node $firstDateNode, Node $secondDateNode, SqlWalker $sqlWalker): string
    {
        return '(' . $this->getCalendarMonths($firstDateNode, $secondDateNode, $sqlWalker)
            . ' - (' . $this->getCalendarMonths($firstDateNode, $secondDateNode, $sqlWalker) . ' > 0'
            . ' AND ' . $this->getTimeInMonth($secondDateNode, $sqlWalker)
            . ' < ' . $this->getTimeInMonth($firstDateNode, $sqlWalker) . ')'
            . ' + (' . $this->getCalendarMonths($firstDateNode, $secondDateNode, $sqlWalker) . ' < 0'
            . ' AND ' . $this->getTimeInMonth($secondDateNode, $sqlWalker)
            . ' > ' . $this->getTimeInMonth($firstDateNode, $sqlWalker) . '))';
    }

    protected function getCalendarMonths(Node $firstDateNode, Node $secondDateNode, SqlWalker $sqlWalker): string
    {
        return '(' . $this->getMonthNumber($secondDateNode, $sqlWalker)
            . ' - ' . $this->getMonthNumber($firstDateNode, $sqlWalker) . ')';
    }

    protected function getMonthNumber(Node $dateNode, SqlWalker $sqlWalker): string
    {
        return '(strftime(\'%Y\', ' . $this->getExpressionValue($dateNode, $sqlWalker) . ') * 12'
            . ' + strftime(\'%m\', ' . $this->getExpressionValue($dateNode, $sqlWalker) . '))';
    }

    protected function getTimeInMonth(Node $dateNode, SqlWalker $sqlWalker): string
    {
        return '(strftime(\'%d%H%M%S\', ' . $this->getExpressionValue($dateNode, $sqlWalker) . ')'
            . ' || ' . $this->getFraction($dateNode, $sqlWalker) . ')';
    }
}
