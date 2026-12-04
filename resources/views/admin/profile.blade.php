@extends('admin.layout')
@section('title', 'Manage profile')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">ACCOUNT SECURITY</span><h1>Manage profile</h1><p>Update the name and email used for your administrator account, or change your password.</p></div>
    </div>

    <form class="admin-form" method="POST" action="{{ route('admin.profile.update') }}">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <div class="field"><label for="name">ADMINISTRATOR NAME *</label><input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" autocomplete="name" required>@error('name')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="field"><label for="email">LOGIN EMAIL *</label><input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" autocomplete="email" required>@error('email')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="field full"><h2>Change password</h2><small>Leave these fields empty to keep your current password. Use at least 10 characters.</small></div>
            <div class="field"><label for="current_password">CURRENT PASSWORD</label><input id="current_password" type="password" name="current_password" autocomplete="current-password">@error('current_password')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="field"><label for="password">NEW PASSWORD</label><input id="password" type="password" name="password" autocomplete="new-password">@error('password')<small class="field-error">{{ $message }}</small>@enderror</div>
            <div class="field"><label for="password_confirmation">CONFIRM NEW PASSWORD</label><input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password"></div>
        </div>
        <div class="form-actions"><button class="button" type="submit">Save profile</button></div>
    </form>
@endsection
