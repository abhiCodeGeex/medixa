{{-- Status message and validation errors (care app layouts). --}}
@if (session('status'))
    <div class="mx-flash" role="status">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="mx-errors" role="alert">
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
