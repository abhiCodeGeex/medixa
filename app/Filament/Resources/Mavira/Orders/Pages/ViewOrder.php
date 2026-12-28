<?php

namespace App\Filament\Resources\Mavira\Orders\Pages;

use App\Filament\Resources\Mavira\Orders\OrderActions;
use App\Filament\Resources\Mavira\Orders\OrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return OrderActions::all();
    }
}
