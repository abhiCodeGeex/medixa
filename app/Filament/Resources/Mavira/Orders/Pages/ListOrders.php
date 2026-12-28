<?php

namespace App\Filament\Resources\Mavira\Orders\Pages;

use App\Filament\Resources\Mavira\Orders\OrderResource;
use Filament\Resources\Pages\ListRecords;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;
}
