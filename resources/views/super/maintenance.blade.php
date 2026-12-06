@extends('layouts.app')
@section('title', 'Server maintenance')
@section('content')
<div class="mb-4">
    <h1 class="h3 mb-2">Server maintenance</h1>
    <p class="text-secondary mb-0">Run approved Laravel maintenance tasks when shell access is unavailable.</p>
</div>

<div class="alert alert-info">
    This page is restricted to super admins. It does not accept arbitrary shell commands or command arguments.
</div>

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <div class="fw-semibold">The operation was not run.</div>
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-3">
    @foreach($operations as $key => $operation)
        <div class="col-12 col-xl-6">
            <section class="card h-100 {{ $operation['requires_confirmation'] ? 'border border-warning' : '' }}">
                <div class="card-body d-flex flex-column">
                    <h2 class="h5">{{ $operation['label'] }}</h2>
                    <p class="text-secondary">{{ $operation['description'] }}</p>
                    <p class="small mb-3">Runs <code>{{ $operation['display'] }}</code></p>

                    @if($operation['requires_confirmation'])
                        <div class="alert alert-warning small">
                            Database migrations can change production data structures. Back up the database first and run this only after deploying the matching application files. Long-running migrations may exceed shared-host request limits.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('super.maintenance.run') }}" class="mt-auto">
                        @csrf
                        <input type="hidden" name="operation" value="{{ $key }}">

                        @if($operation['requires_confirmation'])
                            <div class="form-check mb-3">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    id="confirm-migrations"
                                    name="confirm_migrations"
                                    value="1"
                                    @checked(old('confirm_migrations') === '1')
                                    required>
                                <label class="form-check-label" for="confirm-migrations">
                                    I have a current database backup and want to run the pending migrations.
                                </label>
                            </div>
                        @endif

                        <button
                            type="submit"
                            class="btn {{ $operation['requires_confirmation'] ? 'btn-warning' : 'btn-primary' }}">
                            {{ $operation['label'] }}
                        </button>
                    </form>
                </div>
            </section>
        </div>
    @endforeach
</div>

@if(session()->has('maintenance_exit_code'))
    <section class="card mt-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2">
            <div>
                <div class="fw-semibold">{{ session('maintenance_operation') }}</div>
                <code class="small">{{ session('maintenance_command') }}</code>
            </div>
            <span class="badge text-bg-{{ (int) session('maintenance_exit_code') === 0 ? 'success' : 'danger' }}">
                {{ (int) session('maintenance_exit_code') === 0 ? 'Completed' : 'Failed' }}
            </span>
        </div>
        <pre class="m-3 mb-3 p-3 bg-dark text-light rounded-3" style="white-space: pre-wrap; overflow-wrap: anywhere; max-height: 28rem; overflow: auto;">{{ session('maintenance_output') ?: 'The command completed without console output.' }}</pre>
    </section>
@endif
@endsection
