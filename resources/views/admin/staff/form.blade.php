@extends('admin.layouts.app')

@php($editing = $member->exists)
@section('title', $editing ? 'Edit staff' : 'Add staff')
@section('crumb', 'Staff')
@section('heading'){!! $editing ? 'Edit <em>'.e($member->name).'</em>' : 'Add <em>staff</em>' !!}@endsection
@section('actions')
    <a href="{{ route('admin.staff.index') }}" class="btn btn--ghost btn--sm"><x-admin.icon name="arrow-left" size="14" /> All staff</a>
@endsection

@section('content')
    <form method="post" action="{{ $editing ? route('admin.staff.update', $member) : route('admin.staff.store') }}" class="card card-pad form" style="max-width: 820px;" autocomplete="off">
        @csrf
        @if ($editing) @method('put') @endif
        <div class="form-row">
            <div class="field"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $member->name) }}" class="input" required>@error('name')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $member->email) }}" class="input" required>@error('email')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="password">{{ $editing ? 'New password' : 'Password' }}</label><input id="password" type="password" name="password" class="input" minlength="8" autocomplete="new-password" @required(! $editing)><small>{{ $editing ? 'Leave empty to keep the current one.' : 'At least 8 characters. They can change it under My account.' }}</small>@error('password')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="field"><label for="password_confirmation">Password again</label><input id="password_confirmation" type="password" name="password_confirmation" class="input" autocomplete="new-password" @required(! $editing)></div>
        </div>
        <div class="field">
            <label for="role">Role</label>
            <select id="role" name="role" class="select">
                <option value="staff" @selected(old('role', $member->role) === 'staff')>Staff: only what is ticked below</option>
                <option value="admin" @selected(old('role', $member->role) === 'admin')>Owner: everything, staff accounts too</option>
            </select>
        </div>
        <div class="field">
            <span class="field-label">Staff can open</span>
            <div class="checks" style="grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));">
                @foreach (\App\Models\User::AREAS as $key => $label)
                    <label class="check"><input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, old('permissions', $member->permissions ?? []), true))> {{ $label }}</label>
                @endforeach
            </div>
        </div>
        @if ($member->two_factor_secret)
            <label class="check"><input type="checkbox" name="reset_two_factor" value="1"> Turn off two-step sign-in (they lost their phone)</label>
        @endif
        <div class="form-actions"><button type="submit" class="btn"><x-admin.icon name="check" size="15" /> Save</button></div>
    </form>
@endsection
