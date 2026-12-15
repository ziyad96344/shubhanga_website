<?php

namespace App\Support;

/** A book in the cart sold out, or has fewer copies left than asked for, while the order was being placed. */
class OutOfStock extends \RuntimeException
{
    public function __construct(int $left, string $name)
    {
        parent::__construct($left > 0
            ? "Only {$left} ".($left === 1 ? 'copy' : 'copies')." of “{$name}” left. We have updated your cart; please check it and order again."
            : "“{$name}” has just sold out and is no longer in your cart.");
    }
}
