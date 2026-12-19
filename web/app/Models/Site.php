<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['client_id', 'domain', 'alias', 'platform'])]
class Site extends Model
{
    use HasFactory;

    public const PLATFORMS = ['wordpress' => 'WordPress', 'static' => 'Strona statyczna'];

    /** Mirrors site_alias in contracts/job.schema.json. */
    public const ALIAS_PATTERN = '/^[a-z0-9][a-z0-9-]{0,39}$/';

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WorkerTask::class, 'site_alias', 'alias');
    }

    public function lastCheck(): ?WorkerTask
    {
        return $this->tasks()->where('type', 'site.check')->whereIn('status', ['done', 'failed'])
            ->latest('finished_at')->first();
    }
}
