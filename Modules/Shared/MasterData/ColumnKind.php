<?php

namespace Modules\Shared\MasterData;

enum ColumnKind
{
    case Text;
    case Integer;
    case Number;
    case Choice;
    case DateTime;
    case Lookup;
    case WordList;
}
