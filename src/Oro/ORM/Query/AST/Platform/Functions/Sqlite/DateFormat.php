<?php
declare(strict_types=1);

namespace Oro\ORM\Query\AST\Platform\Functions\Sqlite;

use Doctrine\ORM\Query\AST\Literal;
use Doctrine\ORM\Query\AST\Node;
use Doctrine\ORM\Query\QueryException;
use Doctrine\ORM\Query\SqlWalker;
use Oro\ORM\Query\AST\Functions\String\DateFormat as BaseFunction;
use Oro\ORM\Query\AST\Platform\Functions\PlatformFunctionNode;

class DateFormat extends PlatformFunctionNode
{
    /**
     * SQL per MySQL specifier, "{date}" is replaced with the date expression.
     * strftime() lacks names and 12-hour formats before SQLite 3.46, so they are computed.
     *
     * @var array
     */
    private static array $map = [
        '%a' => "substr('SunMonTueWedThuFriSat', strftime('%w', {date}) * 3 + 1, 3)",
        '%b' => "substr('JanFebMarAprMayJunJulAugSepOctNovDec', strftime('%m', {date}) * 3 - 2, 3)",
        '%c' => "CAST(strftime('%m', {date}) AS INTEGER)",
        '%d' => "strftime('%d', {date})",
        '%e' => "CAST(strftime('%d', {date}) AS INTEGER)",
        '%f' => "substr(substr({date}, 21) || '000000', 1, 6)",
        '%H' => "strftime('%H', {date})",
        '%h' => "substr('0' || ((strftime('%H', {date}) + 11) % 12 + 1), -2)",
        '%I' => "substr('0' || ((strftime('%H', {date}) + 11) % 12 + 1), -2)",
        '%i' => "strftime('%M', {date})",
        '%j' => "strftime('%j', {date})",
        '%k' => "CAST(strftime('%H', {date}) AS INTEGER)",
        '%l' => "(strftime('%H', {date}) + 11) % 12 + 1",
        '%M' => "CASE strftime('%m', {date}) WHEN '01' THEN 'January' WHEN '02' THEN 'February'"
            . " WHEN '03' THEN 'March' WHEN '04' THEN 'April' WHEN '05' THEN 'May' WHEN '06' THEN 'June'"
            . " WHEN '07' THEN 'July' WHEN '08' THEN 'August' WHEN '09' THEN 'September'"
            . " WHEN '10' THEN 'October' WHEN '11' THEN 'November' WHEN '12' THEN 'December' END",
        '%m' => "strftime('%m', {date})",
        '%p' => "substr('AMPM', (strftime('%H', {date}) / 12) * 2 + 1, 2)",
        '%r' => "substr('0' || ((strftime('%H', {date}) + 11) % 12 + 1), -2) || strftime(':%M:%S ', {date})"
            . " || substr('AMPM', (strftime('%H', {date}) / 12) * 2 + 1, 2)",
        '%S' => "strftime('%S', {date})",
        '%s' => "strftime('%S', {date})",
        '%T' => "strftime('%H:%M:%S', {date})",
        '%W' => "CASE strftime('%w', {date}) WHEN '0' THEN 'Sunday' WHEN '1' THEN 'Monday'"
            . " WHEN '2' THEN 'Tuesday' WHEN '3' THEN 'Wednesday' WHEN '4' THEN 'Thursday'"
            . " WHEN '5' THEN 'Friday' WHEN '6' THEN 'Saturday' END",
        '%Y' => "strftime('%Y', {date})",
        '%y' => "substr(strftime('%Y', {date}), 3)",
        '%%' => "'%'",
    ];

    public function getSql(SqlWalker $sqlWalker): string
    {
        /** @var Node $date */
        $date = $this->parameters[BaseFunction::DATE_KEY];
        /** @var Node $format */
        $format = $this->parameters[BaseFunction::FORMAT_KEY];

        if (!$format instanceof Literal) {
            throw QueryException::syntaxError('DATE_FORMAT supports only a string literal as format on SQLite');
        }

        // Strip the quotes of the SQL literal, the content stays escaped.
        $content = \substr($this->getExpressionValue($format, $sqlWalker), 1, -1);
        $tokens = \preg_split('/(%[^\'])/', $content, -1, \PREG_SPLIT_DELIM_CAPTURE | \PREG_SPLIT_NO_EMPTY);

        $parts = [];
        $text = '';
        foreach ($tokens as $token) {
            if (!isset(self::$map[$token])) {
                $text .= $token;
                continue;
            }
            if ($text !== '') {
                $parts[] = "'" . $text . "'";
                $text = '';
            }
            $parts[] = $this->getSpecifierSql(self::$map[$token], $date, $sqlWalker);
        }
        if ($text !== '' || !$parts) {
            $parts[] = "'" . $text . "'";
        }

        return '(' . \implode(' || ', $parts) . ')';
    }

    private function getSpecifierSql(string $template, Node $date, SqlWalker $sqlWalker): string
    {
        $segments = \explode('{date}', $template);
        $sql = \array_shift($segments);
        foreach ($segments as $segment) {
            // Walked once per occurrence, so that a query parameter is registered for each of them.
            $sql .= $this->getExpressionValue($date, $sqlWalker) . $segment;
        }

        return '(' . $sql . ')';
    }
}
