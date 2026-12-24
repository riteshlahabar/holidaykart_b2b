<?php

namespace Modules\Shared\MasterData\Sheets;

final readonly class Sheet
{
    /**
     * @param  array<int, string>  $header  position => column title
     * @param  array<int, array<int, string>>  $rows  row number in the file => position => cell; empty rows are left out
     */
    public function __construct(public array $header, public array $rows) {}
}
