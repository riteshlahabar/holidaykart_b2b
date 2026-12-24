<?php

namespace Modules\Shared\MasterData\Exceptions;

use RuntimeException;

/** Nothing of the file was saved. */
final class ImportRejected extends RuntimeException
{
    private const SHOWN = 25;

    /** @param  list<string>  $messages */
    public function __construct(public readonly array $messages)
    {
        parent::__construct('The import was rejected.');
    }

    /** @return list<string> */
    public function summary(): array
    {
        $more = count($this->messages) - self::SHOWN;

        return ['Nothing was imported. Correct these and upload the file again:', ...array_slice($this->messages, 0, self::SHOWN), ...$more > 0 ? ["... and {$more} more."] : []];
    }
}
