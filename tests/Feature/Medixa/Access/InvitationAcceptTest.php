<?php

namespace Tests\Feature\Medixa\Access;

use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

class InvitationAcceptTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private function invitation(Participant $participant, array $attributes = []): Invitation
    {
        return Invitation::query()->create($attributes + [
            'participant_id' => $participant->id,
            'email' => 'invitee@example.com',
            'level' => 2,
            'invited_by' => $participant->owner_user_id,
        ]);
    }

    public function test_guest_sees_invitation_and_intended_url_is_set(): void
    {
        $participant = $this->participantFor(null, ['first_name' => 'Ava', 'last_name' => 'Lee']);
        $invitation = $this->invitation($participant);
        $url = route('medixa.invitations.show', $invitation->token);

        $this->get($url)
            ->assertOk()
            ->assertSee('Ava Lee')
            ->assertSee('Support worker')
            ->assertSee(route('medixa.register', ['email' => 'invitee@example.com']), false)
            ->assertSessionHas('url.intended', $url);
    }

    public function test_wrong_email_gets_403(): void
    {
        $invitation = $this->invitation($this->participantFor());

        $this->actingAs($this->careUser(['email' => 'someone.else@example.com']))
            ->post(route('medixa.invitations.accept', $invitation->token))
            ->assertForbidden();

        $this->assertNull($invitation->fresh()->accepted_at);
    }

    public function test_correct_user_accepts_and_gets_access(): void
    {
        $participant = $this->participantFor();
        $invitation = $this->invitation($participant);
        $user = $this->careUser(['email' => 'Invitee@Example.com']);

        $this->actingAs($user)->get(route('medixa.invitations.show', $invitation->token))
            ->assertOk()->assertSee('Accept invitation');

        $this->actingAs($user)->post(route('medixa.invitations.accept', $invitation->token))->assertRedirect();

        $this->assertSame(2, ParticipantAccess::query()->where('participant_id', $participant->id)->where('user_id', $user->id)->value('level'));
        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertTrue(AccessLog::query()->where('action', 'invite_accepted')->exists());

        // Used link can't be accepted again.
        $this->actingAs($user)->post(route('medixa.invitations.accept', $invitation->token))->assertStatus(410);
    }

    public function test_expired_and_unknown_tokens_are_rejected(): void
    {
        $invitation = $this->invitation($this->participantFor(), ['expires_at' => now()->subDay()]);

        $this->get(route('medixa.invitations.show', $invitation->token))->assertStatus(410)->assertSee('Invitation expired');
        $this->actingAs($this->careUser(['email' => 'invitee@example.com']))
            ->post(route('medixa.invitations.accept', $invitation->token))->assertStatus(410);
        $this->get(route('medixa.invitations.show', 'nope'))->assertNotFound();
    }
}
