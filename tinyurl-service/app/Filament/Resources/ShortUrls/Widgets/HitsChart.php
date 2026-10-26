<?php

namespace App\Filament\Resources\ShortUrls\Widgets;

use App\Models\ShortUrl;
use App\Models\ShortUrlHit;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Model;

/** Hits per day for one link over the last 30 days. */
class HitsChart extends ChartWidget
{
    public ?Model $record = null;

    protected ?string $heading = 'Hits per day (last 30 days)';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $from = now()->subDays(29)->startOfDay();
        $counts = [];

        if ($this->record instanceof ShortUrl) {
            ShortUrlHit::query()
                ->where('short_url_id', $this->record->getKey())
                ->where('hit_at', '>=', $from)
                ->pluck('hit_at')
                ->each(function ($at) use (&$counts): void {
                    $day = $at->format('Y-m-d');
                    $counts[$day] = ($counts[$day] ?? 0) + 1;
                });
        }

        $labels = [];
        $data = [];
        for ($day = $from->copy(); $day->lte(now()); $day->addDay()) {
            $labels[] = $day->format('j M');
            $data[] = $counts[$day->format('Y-m-d')] ?? 0;
        }

        return [
            'datasets' => [['label' => 'Hits', 'data' => $data, 'fill' => true]],
            'labels' => $labels,
        ];
    }
}
