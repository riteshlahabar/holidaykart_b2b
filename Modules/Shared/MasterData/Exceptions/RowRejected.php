<?php

namespace Modules\Shared\MasterData\Exceptions;

use RuntimeException;

final class RowRejected extends RuntimeException
{
    /** @param  list<string>  $messages */
    public function __construct(public readonly array $messages)
    {
        parent::__construct('The row was rejected.');
    }
}
