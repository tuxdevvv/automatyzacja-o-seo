<?php

namespace App\Support;

use App\Models\AuditEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Who did what and when. Details must never hold passwords, keys or 2FA secrets.
 */
class Audit
{
    public const LABELS = [
        'login' => 'Logowanie',
        'login.failed' => 'Nieudane logowanie',
        'logout' => 'Wylogowanie',
        'client.created' => 'Nowy klient',
        'client.updated' => 'Zmiana danych klienta',
        'site.created' => 'Nowa strona',
        'site.check' => 'Zlecone sprawdzenie strony',
        'user.created' => 'Nowe konto klienta',
        'access.denied' => 'Odmowa dostępu',
    ];

    public static function record(string $action, ?Model $subject = null, array $details = [], ?User $user = null): AuditEntry
    {
        return AuditEntry::create([
            'user_id' => ($user ?? auth()->user())?->getKey(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'details' => $details ?: null,
            'ip' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
