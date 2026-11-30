<?php

namespace App\Filament\Resources\Medixa\Orders\Pages;

use App\Filament\Resources\Medixa\Orders\OrderResource;
use Filament\Resources\Pages\ListRecords;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;
}
