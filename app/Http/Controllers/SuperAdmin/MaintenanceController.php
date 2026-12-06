<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    /**
     * @var array<string, array{
     *     label: string,
     *     description: string,
     *     command: string,
     *     arguments: array<string, bool>,
     *     display: string,
     *     requires_confirmation: bool
     * }>
     */
    private const OPERATIONS = [
        'migration_status' => [
            'label' => 'Check migration status',
            'description' => 'Show which database migrations have run without changing the database.',
            'command' => 'migrate:status',
            'arguments' => [],
            'display' => 'php artisan migrate:status',
            'requires_confirmation' => false,
        ],
        'clear_optimized_cache' => [
            'label' => 'Clear application caches',
            'description' => 'Clear cached configuration, routes, views, events, and optimized files.',
            'command' => 'optimize:clear',
            'arguments' => [],
            'display' => 'php artisan optimize:clear',
            'requires_confirmation' => false,
        ],
        'run_migrations' => [
            'label' => 'Run pending migrations',
            'description' => 'Apply database migrations included in the deployed application files.',
            'command' => 'migrate',
            'arguments' => ['--force' => true],
            'display' => 'php artisan migrate --force',
            'requires_confirmation' => true,
        ],
        'create_storage_link' => [
            'label' => 'Create storage link',
            'description' => 'Create the public storage symlink required for uploaded files.',
            'command' => 'storage:link',
            'arguments' => [],
            'display' => 'php artisan storage:link',
            'requires_confirmation' => false,
        ],
    ];

    public function index(Request $request): View
    {
        $this->authorizeSuperAdmin($request);

        return view('super.maintenance', [
            'operations' => self::OPERATIONS,
        ]);
    }

    public function execute(Request $request, AuditLogger $auditor): RedirectResponse
    {
        $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'operation' => ['required', 'string', Rule::in(array_keys(self::OPERATIONS))],
        ]);

        $operationKey = $validated['operation'];
        $operation = self::OPERATIONS[$operationKey];

        if ($operation['requires_confirmation']) {
            $request->validate([
                'confirm_migrations' => ['required', 'accepted'],
            ]);
        }

        Log::notice('Super-admin maintenance operation started.', [
            'user_id' => $request->user()->id,
            'operation' => $operationKey,
            'command' => $operation['command'],
        ]);

        $exitCode = Artisan::call($operation['command'], $operation['arguments']);
        $output = trim(Artisan::output());

        $auditor->record(
            $request,
            'superadmin.maintenance.executed',
            null,
            null,
            null,
            [
                'operation' => $operationKey,
                'command' => $operation['command'],
                'exit_code' => $exitCode,
            ],
        );

        $message = $exitCode === 0
            ? "{$operation['label']} completed."
            : "{$operation['label']} failed with exit code {$exitCode}.";

        return redirect()
            ->route('super.maintenance.index')
            ->with($exitCode === 0 ? 'success' : 'error', $message)
            ->with('maintenance_operation', $operation['label'])
            ->with('maintenance_command', $operation['display'])
            ->with('maintenance_output', $output)
            ->with('maintenance_exit_code', $exitCode);
    }

    private function authorizeSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->hasRole('Super Admin'), 403);
    }
}
