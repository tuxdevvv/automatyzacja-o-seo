<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WorkerTask extends Model
{
    use HasUuids;

    public const TYPES = ['site.check']; // closed list, mirrors contracts/job.schema.json

    protected $guarded = [];

    protected $attributes = ['payload' => '{}', 'status' => 'queued', 'attempt' => 0];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempt' => 'integer',
            'result' => 'array',
            'lease_until' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** The job exactly as the worker receives it (contracts/job.schema.json). */
    public function toJobJson(): string
    {
        return json_encode([
            'id' => $this->id,
            'type' => $this->type,
            'site_alias' => $this->site_alias,
            'attempt' => $this->attempt,
            'created_at' => $this->created_at->utc()->format('Y-m-d\TH:i:s\Z'),
            'payload' => (object) ($this->payload ?? []),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }
}
