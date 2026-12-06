@extends('layouts.app')
@section('title','Change password')
@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card"><div class="card-body p-4">
            <h4>Set a secure password</h4>
            <p class="text-secondary">A password change is required for this account.</p>
            <form method="POST" action="{{ route('password.update') }}">
                @csrf @method('PUT')
                <div class="mb-3"><label class="form-label">New password</label><input type="password" name="password" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Confirm password</label><input type="password" name="password_confirmation" class="form-control" required></div>
                @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                <button class="btn btn-primary">Update password</button>
            </form>
        </div></div>
    </div>
</div>
@endsection
