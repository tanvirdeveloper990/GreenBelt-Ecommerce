<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class DatabaseMigrationController extends Controller
{
    public function show(Request $request)
    {
        $this->authorizeSuperAdmin($request);

        return response()->view('maintenance.migrate')->header('Cache-Control', 'no-store');
    }

    public function run(Request $request)
    {
        $this->authorizeSuperAdmin($request);

        try {
            $exitCode = Artisan::call('migrate', ['--force' => true, '--isolated' => '75']);
        } catch (Throwable $exception) {
            report($exception);

            return to_route('admin.migrate.show')->with('migration_error', 'Database update failed. Check the Laravel log for details.');
        }

        return match ($exitCode) {
            0 => to_route('admin.migrate.show')->with('migration_success', 'Database is up to date.'),
            75 => to_route('admin.migrate.show')->with('migration_error', 'A database update is already running.'),
            default => to_route('admin.migrate.show')->with('migration_error', 'Database update failed. Check the server logs.'),
        };
    }

    private function authorizeSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->is_admin && $request->user()->is_super_admin, 403);
    }
}
