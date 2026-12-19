@php($kind = ['done' => 'ok', 'failed' => 'bad'][$task->status] ?? 'warn')
<span class="chip {{ $kind }}">{{ ['queued' => 'w kolejce', 'leased' => 'w toku', 'done' => 'gotowe', 'failed' => 'błąd'][$task->status] ?? $task->status }}</span>
