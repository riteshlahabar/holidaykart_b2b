<?php

namespace Modules\Shared\MasterData;

final readonly class ImportResult
{
    public function __construct(public int $added, public int $changed, public int $unchanged) {}

    public function message(): string
    {
        return "Import done: {$this->added} added, {$this->changed} changed, {$this->unchanged} without changes.";
    }
}
