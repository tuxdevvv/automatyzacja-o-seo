<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

/**
 * One-time installer for hosting without a console (Getspace): runs migrations and creates
 * the first admin. Reachable only while INSTALL_TOKEN is set and the URL carries it.
 */
class InstallController
{
    public function show(string $token): View
    {
        $this->guard($token);

        try {
            DB::connection()->getPdo();
            $dbOk = true;
            $dbError = null;
        } catch (Throwable $e) {
            $dbOk = false;
            $dbError = class_basename($e);
        }
        $migrated = $dbOk && Schema::hasTable('migrations');
        $pending = [];
        if ($migrated) {
            $migrator = app('migrator');
            $ran = $migrator->getRepository()->getRan();
            $pending = array_values(array_diff(array_keys($migrator->getMigrationFiles(database_path('migrations'))), $ran));
        }

        return view('install.show', [
            'token' => $token,
            'dbOk' => $dbOk,
            'dbError' => $dbError,
            'migrated' => $migrated,
            'pending' => $pending,
            'hasAdmin' => $migrated && $pending === [] && User::where('role', 'admin')->exists(),
        ]);
    }

    public function migrate(string $token): RedirectResponse
    {
        $this->guard($token);
        Artisan::call('migrate', ['--force' => true, '--no-ansi' => true]);

        return back()->with('status', 'Migracje wykonane.');
    }

    public function createAdmin(Request $request, string $token): RedirectResponse
    {
        $this->guard($token);
        abort_if(User::where('role', 'admin')->exists(), 403, 'Admin już istnieje.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);
        User::create([...$data, 'role' => 'admin']);

        return redirect()->route('login')->with('status', 'Konto admina utworzone. Zaloguj się i usuń INSTALL_TOKEN z .env.');
    }

    private function guard(string $token): void
    {
        $expected = (string) config('panel.install_token');
        abort_unless(strlen($expected) >= 32 && hash_equals($expected, $token), 404);
    }
}
