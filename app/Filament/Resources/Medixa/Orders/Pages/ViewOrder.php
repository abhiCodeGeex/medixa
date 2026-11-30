<?php

namespace App\Filament\Resources\Medixa\Orders\Pages;

use App\Filament\Resources\Medixa\Orders\OrderActions;
use App\Filament\Resources\Medixa\Orders\OrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return OrderActions::all();
    }
}
