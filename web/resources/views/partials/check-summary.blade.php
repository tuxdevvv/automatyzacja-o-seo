{{-- One line about a site.check task, for people rather than machines. --}}
@if ($task === null)
    <span class="muted">Jeszcze nie sprawdzana</span>
@elseif ($task->status === 'done')
    WordPress {{ $task->result['wp_version'] ?? '?' }}
@elseif ($task->status === 'failed')
    <span class="muted">Nie udało się sprawdzić</span>
@else
    <span class="muted">Czeka na sprawdzenie</span>
@endif
