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
            $dbError = self::describeDbError($e);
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

    /**
     * Owner-facing hint for a failed connection. Never includes the password.
     */
    public static function describeDbError(Throwable $e): string
    {
        $message = $e->getMessage();
        $config = config('database.connections.'.config('database.default'));
        $hints = [
            '1045' => 'zły użytkownik albo hasło',
            '1044' => 'użytkownik nie ma dostępu do tej bazy',
            '1049' => 'nie ma bazy o takiej nazwie',
            '2002' => 'serwer bazy nie odpowiada (sprawdź DB_HOST=localhost)',
        ];
        $hint = 'nieznany błąd';
        foreach ($hints as $code => $text) {
            if (str_contains($message, '['.$code.']') || str_contains($message, ' '.$code.' ')) {
                $hint = $text.' (kod '.$code.')';
                break;
            }
        }
        if (($config['database'] ?? '') === '' || ($config['username'] ?? '') === '') {
            $hint = 'pusta nazwa bazy albo użytkownika w .env';
        }

        return sprintf('%s; baza: „%s”, użytkownik: „%s”', $hint, $config['database'] ?? '', $config['username'] ?? '');
    }
}
