@extends('layouts.app')
@section('content')
<div class="row justify-content-center align-items-center" style="min-height:90vh">
    <div class="col-sm-10 col-md-5 col-lg-4">
        <div class="card">
            <div class="card-body p-4">
                <h3 class="fw-bold mb-1">Welcome back</h3>
                <p class="text-secondary mb-4">Sign in to your workspace</p>
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    <button class="btn btn-primary w-100 py-2">Sign in</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
