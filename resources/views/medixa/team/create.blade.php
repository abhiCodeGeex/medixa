@extends('medixa.layouts.app')
@section('title', 'Team')
@section('heading', 'Create your organisation')
@section('subheading', 'Set up your provider organisation, then invite your staff once. Their level applies to every participant of the organisation.')
@section('content')
    <div class="mx-card" style="max-width:640px">
        <h2 style="margin-top:0;font-size:18px">Create your organisation</h2>
        <p class="mx-muted">You become the owner with level {{ config('medixa.manage_level', 4) }} ({{ config('medixa.levels.'.config('medixa.manage_level', 4)) }}).
            Participants you create from now on belong to the organisation, so your team can open them at their team level.
            Family and others can still be invited to a single participant from that participant's access page.</p>
        <form method="post" action="{{ route('medixa.team.store') }}">
            @csrf
            <div class="mx-field">
                <label for="org-name">Organisation name</label>
                <input type="text" id="org-name" name="name" value="{{ old('name') }}" required maxlength="255">
            </div>
            <div class="mx-grid-2">
                <div class="mx-field">
                    <label for="org-abn">ABN <span class="mx-muted">(optional)</span></label>
                    <input type="text" id="org-abn" name="abn" value="{{ old('abn') }}" maxlength="20">
                </div>
                <div class="mx-field">
                    <label for="org-phone">Phone <span class="mx-muted">(optional)</span></label>
                    <input type="text" id="org-phone" name="phone" value="{{ old('phone') }}" maxlength="40">
                </div>
            </div>
            @if ($movable > 0)
                <div class="mx-field">
                    <label style="display:flex;gap:8px;align-items:center;font-weight:400">
                        <input type="checkbox" name="move_participants" value="1" @checked(old('move_participants', true))>
                        Move my existing participants into it ({{ $movable }} {{ \Illuminate\Support\Str::plural('participant', $movable) }})
                    </label>
                </div>
            @endif
            <button type="submit" class="mx-btn mx-btn-primary">Create organisation</button>
        </form>
    </div>
@endsection
