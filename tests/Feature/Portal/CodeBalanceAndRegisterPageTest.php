<?php

namespace Tests\Feature\Portal;

use App\Enums\UserType;
use App\Filament\Portal\Pages\CodeBalance;
use App\Filament\Portal\Pages\PurchaseCodes;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\Profile;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Legacy showed one "code availability balance" on both Code Balance and Purchase Codes
 * (model/code.php getPendingCodes). Purchase Codes also dropped expired codes, so the two pages
 * disagreed. And legacy registration sat inside the site header and footer
 * (controller/register.php), which the portal register page lacked.
 */
class CodeBalanceAndRegisterPageTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function code_balance_and_purchase_codes_show_the_same_balance_expired_codes_included(): void
    {
        $client = Client::factory()->create();
        $member = ClientUser::factory()->primary()->create(['client_id' => $client->id, 'email' => 'balance@yopmail.com', 'status' => true]);
        $member->refresh();
        $slot = ['client_id' => $client->id, 'user_id' => $member->id, 'update_or_not' => false];

        Profile::factory()->create($slot + ['deleted' => false, 'expired_at' => now()->addYear()]);
        Profile::factory()->create($slot + ['deleted' => false, 'expired_at' => now()->subYear()]);  // expired: listed for renewal
        Profile::factory()->create($slot + ['deleted' => true, 'expired_at' => now()->addYear()]);   // deleted: not available

        $user = User::query()->findOrFail($member->auth_user_id);
        $user->update(['user_type' => UserType::Portal, 'admin_role' => null]);
        $this->actingAs($user);
        Filament::setCurrentPanel('portal');

        $this->assertSame(2, Livewire::test(CodeBalance::class)->instance()->availabilityBalance());
        $this->assertSame(2, Livewire::test(PurchaseCodes::class)->instance()->availabilityBalance());
    }

    #[Test]
    public function the_register_page_sits_inside_the_site_header_and_footer(): void
    {
        $this->get('/portal/register')
            ->assertOk()
            ->assertSee('class="mkt__header"', false)
            ->assertSee('class="mkt__footer"', false)
            ->assertSee('css/marketing.css', false)
            // The header's Login popup must not reuse the register form's own field ids.
            ->assertSee('id="mkt-login-email"', false)
            ->assertSee('wire:model="data.email"', false);
    }

    #[Test]
    public function marketing_pages_keep_their_header_footer_and_login_popup(): void
    {
        $this->get(route('marketing.pricing'))
            ->assertOk()
            ->assertSee('class="mkt__header"', false)
            ->assertSee('class="mkt__footer"', false)
            ->assertSee('id="email"', false);
    }

    #[Test]
    public function the_forgotten_password_page_also_sits_inside_the_site_header_and_footer(): void
    {
        // Legacy welcome.php action_forgot used the site template like every public page.
        $this->get('/portal/password-reset/request')
            ->assertOk()
            ->assertSee('class="mkt__header"', false)
            ->assertSee('class="mkt__footer"', false);
    }
}
