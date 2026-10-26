<?php

namespace Tests\Feature;

use App\Filament\Resources\ShortUrls\Pages\ListShortUrls;
use App\Filament\Resources\ShortUrls\Pages\ViewShortUrl;
use App\Filament\Resources\ShortUrls\RelationManagers\HitsRelationManager;
use App\Filament\Resources\ShortUrls\ShortUrlResource;
use App\Filament\Resources\ShortUrls\Widgets\HitsChart;
use App\Models\Client;
use App\Models\ShortUrl;
use App\Models\ShortUrlHit;
use App\Models\User;
use App\Services\HitRecorder;
use App\Services\ShortUrlService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HitTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

    private const WINDOWS_CHROME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36';

    private Client $client;

    private ShortUrl $link;

    protected function setUp(): void
    {
        parent::setUp();

        // Hits are written after the response; run that work straight away in tests.
        $this->withoutDefer();
        Filament::setCurrentPanel('admin');

        $this->client = Client::query()->create(['name' => 'Mine']);
        [$this->link] = app(ShortUrlService::class)->shorten($this->client, 'https://example.com/page');
    }

    #[Test]
    public function opening_a_link_records_who_opened_it_and_counts_it(): void
    {
        $this->withHeaders(['User-Agent' => self::IPHONE, 'Referer' => 'https://www.facebook.com/some/post'])
            ->get('/'.$this->link->code)
            ->assertRedirect('https://example.com/page');

        $hit = ShortUrlHit::query()->sole();
        $this->assertSame($this->link->id, $hit->short_url_id);
        $this->assertSame($this->client->id, $hit->client_id);
        $this->assertSame('Mobile', $hit->device);
        $this->assertSame('iOS', $hit->platform);
        $this->assertSame('Safari', $hit->browser);
        $this->assertSame('www.facebook.com', $hit->referrer_host);

        $this->withHeaders(['User-Agent' => self::WINDOWS_CHROME])->get('/'.strtolower($this->link->code));

        $fresh = $this->link->fresh();
        $this->assertSame(2, $fresh->hits_count);
        $this->assertNotNull($fresh->last_hit_at);
        $this->assertSame(['Desktop', 'Windows', 'Chrome'], [
            ShortUrlHit::query()->latest('id')->value('device'),
            ShortUrlHit::query()->latest('id')->value('platform'),
            ShortUrlHit::query()->latest('id')->value('browser'),
        ]);
    }

    #[Test]
    public function link_previews_and_bots_are_not_counted(): void
    {
        foreach (['facebookexternalhit/1.1', 'WhatsApp/2.23', 'Googlebot/2.1', 'curl/8.4.0', ''] as $agent) {
            $this->withHeaders(['User-Agent' => $agent])->get('/'.$this->link->code)->assertRedirect();
        }

        $this->assertSame(0, ShortUrlHit::query()->count());
        $this->assertSame(0, $this->link->fresh()->hits_count);
    }

    #[Test]
    public function a_disabled_or_unknown_link_records_nothing(): void
    {
        $this->link->update(['is_active' => false]);

        $this->withHeaders(['User-Agent' => self::IPHONE])->get('/'.$this->link->code)->assertNotFound();
        $this->withHeaders(['User-Agent' => self::IPHONE])->get('/ZZZZZZZ')->assertNotFound();

        $this->assertSame(0, ShortUrlHit::query()->count());
    }

    #[Test]
    public function the_owner_sees_hits_in_the_list_the_history_and_the_chart(): void
    {
        $this->actingAs(User::factory()->create(['client_id' => $this->client->id]));
        $recorder = app(HitRecorder::class);
        $recorder->record($this->link, ['user_agent' => self::IPHONE, 'referrer' => '', 'ip' => '1.2.3.4']);
        $recorder->record($this->link, ['user_agent' => self::WINDOWS_CHROME, 'referrer' => '', 'ip' => '1.2.3.5']);
        $link = $this->link->fresh();

        Livewire::test(ListShortUrls::class)
            ->assertCanSeeTableRecords([$link])
            ->assertTableColumnStateSet('hits_count', 2, $link);

        Livewire::test(HitsRelationManager::class, ['ownerRecord' => $link, 'pageClass' => ViewShortUrl::class])
            ->assertCanSeeTableRecords(ShortUrlHit::query()->get())
            ->assertCountTableRecords(2);

        $this->get(ShortUrlResource::getUrl('view', ['record' => $link]))->assertOk()->assertSee('Total hits');

        $chart = Livewire::test(HitsChart::class, ['record' => $link])->instance();
        $data = (fn () => $this->getData())->call($chart);
        $this->assertCount(30, $data['labels']);
        $this->assertSame(2, array_sum($data['datasets'][0]['data']));
    }

    #[Test]
    public function another_client_cannot_see_these_hits(): void
    {
        app(HitRecorder::class)->record($this->link, ['user_agent' => self::IPHONE, 'referrer' => '', 'ip' => null]);

        $other = Client::query()->create(['name' => 'Other']);
        $this->actingAs(User::factory()->create(['client_id' => $other->id]));

        $this->get(ShortUrlResource::getUrl('view', ['record' => $this->link]))->assertNotFound();
        Livewire::test(ListShortUrls::class)->assertCanNotSeeTableRecords([$this->link]);
    }
}
