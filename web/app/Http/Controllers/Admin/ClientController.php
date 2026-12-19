<?php

namespace App\Http\Controllers\Admin;

use App\Models\Client;
use App\Models\Site;
use App\Models\User;
use App\Support\Audit;
use App\Worker\TaskQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ClientController
{
    public function index(): View
    {
        return view('admin.clients.index', [
            'clients' => Client::withCount(['sites', 'users'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:190'],
        ]);
        $client = Client::create($data);
        Audit::record('client.created', $client, ['name' => $client->name]);

        return redirect()->route('admin.clients.show', $client)->with('status', 'Klient dodany. Dodaj jego stronę.');
    }

    public function show(Client $client): View
    {
        return view('admin.clients.show', [
            'client' => $client,
            'sites' => $client->sites()->orderBy('domain')->get(),
            'users' => $client->users()->orderBy('name')->get(),
            'platforms' => Site::PLATFORMS,
        ]);
    }

    public function storeSite(Request $request, Client $client): RedirectResponse
    {
        $request->merge([
            'domain' => self::normalizeDomain((string) $request->input('domain')),
            'alias' => strtolower(trim((string) $request->input('alias'))),
        ]);
        if ($request->input('alias') === '') {
            $request->merge(['alias' => self::aliasFor($request->input('domain'))]);
        }
        $data = $request->validate([
            'domain' => ['required', 'max:190', 'regex:/^(?=.{1,190}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', Rule::unique('sites', 'domain')],
            'alias' => ['required', 'regex:'.Site::ALIAS_PATTERN, Rule::unique('sites', 'alias')],
            'platform' => ['required', Rule::in(array_keys(Site::PLATFORMS))],
        ], [
            'domain.regex' => 'Podaj samą domenę, np. przyklad.pl (bez https:// i ukośników).',
            'alias.regex' => 'Skrót: małe litery, cyfry i myślniki, do 40 znaków.',
        ]);
        $site = $client->sites()->create($data);
        Audit::record('site.created', $site, ['domain' => $site->domain, 'client_id' => $client->id]);

        return back()->with('status', "Strona {$site->domain} dodana.");
    }

    public function storeUser(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);
        $user = User::create($data + ['role' => 'client', 'client_id' => $client->id]);
        Audit::record('user.created', $user, ['email' => $user->email, 'client_id' => $client->id]);

        return back()->with('status', "Konto {$user->email} gotowe. Przekaż klientowi hasło osobnym kanałem.");
    }

    public function checkSite(Site $site, TaskQueue $queue): RedirectResponse
    {
        $task = $queue->enqueue('site.check', $site->alias);
        Audit::record('site.check', $site, ['task_id' => $task->id]);

        return back()->with('status', "Sprawdzenie {$site->domain} w kolejce. Wykona je worker w domu.");
    }

    /** "https://www.Example.pl/page" -> "www.example.pl" */
    public static function normalizeDomain(string $input): string
    {
        $value = strtolower(trim($input));
        $value = preg_replace('#^[a-z]+://#', '', $value);

        return rtrim(explode('/', $value, 2)[0], '.');
    }

    public static function aliasFor(string $domain): string
    {
        $alias = preg_replace('/[^a-z0-9]+/', '-', preg_replace('/^www\./', '', $domain));

        return trim(substr(trim($alias, '-'), 0, 40), '-');
    }
}
