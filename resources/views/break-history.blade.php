@if($session->breaks->isNotEmpty())
<details class="py-3 text-sm">
<summary class="cursor-pointer text-indigo-600">Break history · {{ $session->breaks->count() }} recorded @if($session->ended_at) · {{ App\Models\TimeEntry::duration($session->breakSeconds()) }} @endif</summary>
@foreach($session->breaks->sortBy('started_at') as $break)
<div class="py-3 border-t break-words">
<strong>{{ $break->category ?? 'Break' }}</strong>
· {{ $break->started_at->format('M j, g:i:s A') }} – {{ $break->ended_at?->format('M j, g:i:s A') ?? 'In progress' }}
@if($break->ended_at)
· {{ App\Models\TimeEntry::duration($break->duration_seconds) }} {{ $break->duration_seconds % 60 }}s
@endif
@if($break->notes)<p>{{ $break->notes }}</p>@endif
</div>
@endforeach
</details>
@endif

