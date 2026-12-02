<?php

namespace App\Enums;

enum StockMoveKind: string
{
    case Add = 'add';       // new boxes into main stock
    case Send = 'send';     // main stock to a store
    case Use = 'use';       // one box used at a store when an order starts soaking
    case Adjust = 'adjust'; // count corrected by an admin
}
