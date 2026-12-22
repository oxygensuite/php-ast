<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

trait SameValueTrait
{
    /**
     * Whether two values are the same: two texts character for character, so the codes "1.1" and "1.10" or "01" and "1"
     * are not, and any others as "==" compares them, so 5 is "5"
     */
    private function isSame(mixed $left, mixed $right): bool
    {
        return is_string($left) && is_string($right) ? $left === $right : $left == $right;
    }
}
