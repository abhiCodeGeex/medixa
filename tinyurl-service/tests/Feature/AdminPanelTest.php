<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Register;
use App\Filament\Resources\ShortUrls\Pages\CreateShortUrl;
use App\Filament\Resources\ShortUrls\Pages\ListShortUrls;
use App\Filament\Resources\ShortUrls\ShortUrlResource;
use App\Models\Client;
use App\Models\ShortUrl;
use App\Models\User;
use App\Services\ShortUrlService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    #[Test]
    public function signing_up_creates_the_users_own_client_account(): void
    {
        Livewire::test(Register::class)
            ->fillForm([
                'client_name' => 'Acme Co',
                'name' => 'Ann',
                'email' => 'ann-tinyurl@yopmail.com',
                'password' => 'password-123',
                'passwordConfirmation' => 'password-123',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'ann-tinyurl@yopmail.com')->sole();

        $this->assertSame('Acme Co', $user->client->name);
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function a_user_only_sees_their_own_clients_links(): void
    {
        $service = app(ShortUrlService::class);

        $mine = Client::query()->create(['name' => 'Mine']);
        $theirs = Client::query()->create(['name' => 'Theirs']);
        [$myLink] = $service->shorten($mine, 'https://example.com/mine');
        [$theirLink] = $service->shorten($theirs, 'https://example.com/theirs');

        $user = User::factory()->create(['client_id' => $mine->id]);
        $this->actingAs($user);

        Livewire::test(ListShortUrls::class)
            ->assertCanSeeTableRecords([$myLink])
            ->assertCanNotSeeTableRecords([$theirLink]);

        $this->get(ShortUrlResource::getUrl('view', ['record' => $theirLink]))->assertNotFound();
    }

    #[Test]
    public function a_link_created_in_the_panel_belongs_to_the_users_client(): void
    {
        $client = Client::query()->create(['name' => 'Mine']);
        $this->actingAs(User::factory()->create(['client_id' => $client->id]));

        Livewire::test(CreateShortUrl::class)
            ->fillForm(['long_url' => 'https://example.com/page'])
            ->call('create')
            ->assertHasNoFormErrors();

        $link = ShortUrl::query()->sole();

        $this->assertSame($client->id, $link->client_id);
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{7}$/', $link->code);
    }

    #[Test]
    public function a_user_without_a_client_cannot_open_the_panel(): void
    {
        $this->actingAs(User::factory()->create(['client_id' => null]));

        $this->get('/admin')->assertForbidden();
    }
}
