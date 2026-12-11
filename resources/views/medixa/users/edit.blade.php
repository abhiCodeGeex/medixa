@extends('medixa.layouts.app')

@section('title', $user->name)
@section('subheading', $user->email.($pending ? ' · invitation pending' : ''))

@section('header_actions')
    <a href="{{ route('medixa.users.index') }}" class="mx-btn mx-btn-soft">Back to users</a>
@endsection

@section('content')
<form method="post" action="{{ route('medixa.users.update', $user) }}" class="mx-card">
    @csrf
    @method('PUT')
    @include('medixa.users._form', ['isNew' => false])
    <button type="submit" class="mx-btn mx-btn-primary">Save user</button>
</form>

<div class="mx-card" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
    <p class="mx-muted" style="margin:0">{{ $pending ? 'Cancelling the invitation deletes this user.' : 'Removing takes away all their access. Their past care notes stay, signed with their name.' }}</p>
    <div style="display:flex;gap:8px">
        @if ($pending)
            <form method="post" action="{{ route('medixa.users.resend', $user) }}">
                @csrf
                <button type="submit" class="mx-btn mx-btn-soft">Resend invite</button>
            </form>
        @endif
        <form method="post" action="{{ route('medixa.users.destroy', $user) }}" onsubmit="return confirm('{{ $pending ? 'Cancel this invitation?' : 'Remove '.e($user->name).'?' }}')">
            @csrf @method('DELETE')
            <button type="submit" class="mx-btn mx-btn-danger">{{ $pending ? 'Cancel invite' : 'Remove user' }}</button>
        </form>
    </div>
</div>
@endsection
