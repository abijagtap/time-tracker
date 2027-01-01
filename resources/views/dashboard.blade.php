@extends('layout')
@section('title','Dashboard')
@section('content')
<header class="flex flex-wrap items-end justify-between gap-4">
<div class="min-w-0">{{ today()->format('l, j F Y') }}
<h1>Good to see you, {{ explode(' ', auth()->user()->name)[0] }}.</h1>
<p>Here’s how you’ve spent your time today.</p></div>
<button class="btn desktop-add" onclick="document.getElementById('manual').showModal()">＋ Add time</button>
</header>
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
<div class="metric dark col-span-2 md:col-span-1">Today’s total<strong>{{ App\Models\TimeEntry::duration($entries->sum('duration_seconds')) }}</strong><small>{{ $entries->count() }} saved {{ Str::plural('session',$entries->count()) }}</small></div>
@foreach(['study','work'] as $category)
@php
    $group = $entries->where('category',$category);
@endphp
<div class="metric {{ $loop->first?'panel':'blue' }}">{{ ucfirst($category) }}<strong>{{ App\Models\TimeEntry::duration($group->sum('duration_seconds')) }}</strong><small>{{ $group->count() }} {{ Str::plural('session',$group->count()) }} today</small></div>
@endforeach
</div>
@php
    $productive = $entries->sum('duration_seconds');
    $breakSeconds = $entries->sum(fn ($entry) => $entry->breakSeconds());
    $count = $entries->sum(fn ($entry) => $entry->breaks->count());
@endphp
<section class="panel mb-6 flex flex-wrap justify-between gap-4">
<div>Break time <strong class="block">{{ App\Models\TimeEntry::duration($breakSeconds) }}</strong></div>
<div>Recorded breaks <strong class="block">{{ $count }}</strong></div>
<div>Saved time including breaks <strong class="block">{{ App\Models\TimeEntry::duration($productive + $breakSeconds) }}</strong></div>
<div>Productivity <strong class="block">{{ App\Models\TimeEntry::productivity($productive, $breakSeconds) }}</strong></div>
</section>
<div class="grid md:grid-cols-2 gap-4 mb-6">
@foreach(['study','work'] as $category)
@php
    $active = $timers->get($category);
    $onBreak = $active?->paused_at && $active->isBlocking();
    $onPause = $active?->paused_at && ! $onBreak;
    $away = $onPause && $timers->contains(fn ($timer) => $timer->isBlocking());
@endphp
<section class="panel min-w-0" id="{{ $category }}">
<div class="flex items-center justify-between mb-6">
<h2 class="mb-0">{{ ucfirst($category) }} timer</h2>
<span class="px-3 py-1 text-sm rounded-full font-semibold {{ !$active?'bg-slate-100 text-slate-600':($active->paused_at?'bg-amber-100 text-amber-800':'bg-emerald-100 text-emerald-800') }}">{{ !$active?'Ready':($onPause?($away?'On hold':'● Paused'):($onBreak?'● On break':'● Running')) }}</span>
</div>
<div class="grid gap-6 items-center">
<div data-time="clock" class="text-4xl lg:text-5xl font-bold tracking-tight tabular-nums text-center">00:00:00</div>
@if($active)
<div class="grid gap-3">
<div class="min-w-0 flex-1 break-words"><strong>{{ ucfirst($active->category) }} · {{ $active->started_at->format('g:i A') }}</strong><p>{{ $active->description }}</p></div>
<form method="post" class="grid gap-3 min-w-0" action="{{ url('timer/'.$active->id.'/'.($active->paused_at?'resume':'break')) }}">
@csrf
@unless($onBreak)
<div class="grid min-w-0 gap-2 min-[480px]:grid-cols-[7fr_13fr]">
<select class="field" name="category" aria-label="Break type">
<option value="">No category</option>
@foreach(App\Models\TimeBreak::CATEGORIES as $type)
<option>{{ $type }}</option>
@endforeach
</select>
<input class="field" name="notes" maxlength="255" aria-label="Break note" placeholder="Optional note">
</div>
@endunless
<div class="timer-actions">
@if($active->paused_at)
<button class="soft" formaction="{{ url('timer/'.$active->id.'/resume') }}">Resume</button>
@endif
@unless($onBreak)
<button class="soft" formaction="{{ url('timer/'.$active->id.'/break') }}">Break</button>
@endunless
@unless($onPause)
<button class="soft" formaction="{{ url('timer/'.$active->id.'/pause') }}">Pause</button>
@endunless
<button class="btn" formaction="{{ url('timer/'.$active->id.'/save') }}">Save Session</button>
</div>
</form>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
const panel = document.getElementById(@json($category));
const initial = {{ $active->elapsedSeconds() }};
const loaded = Date.now();
const onBreak = @json($onBreak);
const onPause = @json($onPause);
const stoppedFor = {{ $onBreak ? max(0, now()->timestamp - $active->paused_at->timestamp) : 0 }};
function displayTime(id, seconds) {
    panel.querySelector('[data-time="'+id+'"]').textContent =
        [Math.floor(seconds/3600),Math.floor(seconds/60)%60,seconds%60].map(n=>String(n).padStart(2,'0')).join(':');
}
function tick() {
    const elapsed = Math.floor((Date.now()-loaded)/1000);
    displayTime('clock', initial + (onBreak || onPause ? 0 : elapsed));
    if (onBreak) displayTime('current-break', stoppedFor + elapsed);
    displayTime('total-breaks', {{ $active->breakSeconds() }} + (onBreak ? stoppedFor + elapsed : 0));
}
tick();
if (!onPause) setInterval(tick,500);
});
</script>
@else
<form method="post" action="{{ url('timer') }}" class="flex flex-col lg:flex-row gap-3 items-stretch">
@csrf
<input type="hidden" name="category" value="{{ $category }}">
<input class="field flex-1" style="margin:0" aria-label="Timer description" name="description" maxlength="255" placeholder="{{ $category === 'study' ? 'e.g. Revise chapter 3' : 'e.g. Prepare weekly report' }}">
<button class="btn whitespace-nowrap">▶ Start {{ ucfirst($category) }}</button>
</form>
@endif
</div>
@if($active)
<div class="mt-4 border-t py-3 flex flex-wrap gap-4 tabular-nums">
@if($onBreak)
<strong class="text-amber-800">Current break <span data-time="current-break"></span></strong>
@endif
<span>Session break time <strong data-time="total-breaks"></strong></span>
<span>Breaks taken <strong>{{ $active->breaks->count() }}</strong></span>
</div>
@include('break-history', ['session' => $active])

@endif
</section>
@endforeach
</div>
<dialog id="manual" aria-label="Manual entry">
<form class="panel space-y-4" method="post" action="{{ url('entries') }}">
@csrf
<div class="flex justify-between"><h2>Manual entry</h2><button type="button" class="text-xl" aria-label="Close" onclick="this.closest('dialog').close()">×</button></div>
@if($errors->any())<div role="alert" class="text-red-700">{{ $errors->first() }}</div>@endif
<div class="grid sm:grid-cols-2 gap-4">
<label>Category<select class="field" name="category"><option value="study">Study</option><option value="work" @selected(old('category')==='work')>Work</option></select></label>
<label>Date<input class="field" required type="date" name="entry_date" value="{{ old('entry_date',$today) }}" max="{{ $today }}"></label>
</div>
<div class="grid grid-cols-2 gap-4">
@foreach(['hours'=>24,'minutes'=>59] as $unit=>$max)
<label>{{ ucfirst($unit) }}<input class="field" required type="number" name="{{ $unit }}" min="0" max="{{ $max }}" value="{{ old($unit,0) }}"></label>
@endforeach
</div>
<label>Description<input class="field" name="description" maxlength="255" placeholder="e.g. Review lecture notes (optional)" value="{{ old('description') }}"></label>
<button class="btn w-full">+ Add time</button>
</form>
</dialog>
@if(old('entry_date') !== null || old('hours') !== null || request()->boolean('add'))
<script>
document.getElementById('manual').showModal();
if (location.search.includes('add=')) {
    const dashboardUrl = new URL(location.href);
    dashboardUrl.searchParams.delete('add');
    history.replaceState(history.state, '', dashboardUrl);
}
</script>
@endif
<section class="panel">
<div class="flex justify-between"><h2>Today's log</h2><a class="font-bold text-indigo-600" href="{{ url('reports') }}">View reports →</a></div>
@forelse($entries as $entry)
<div class="log-row flex flex-wrap items-center gap-2 sm:gap-4 py-5 border-t">
<span class="px-3 py-2 rounded-xl font-semibold {{ $entry->category==='study'?'bg-indigo-100 text-indigo-800':'bg-teal-100 text-teal-800' }}">{{ ucfirst($entry->category) }}</span>
<div class="flex-1 min-w-0 break-words">{{ $entry->description }}<small class="block text-slate-500">{{ $entry->is_manual?'Manual':$entry->started_at->format('g:i A') }}</small></div>
<strong title="{{ $entry->duration_seconds }} seconds">{{ App\Models\TimeEntry::duration($entry->duration_seconds) }}</strong>
<a class="text-indigo-600" href="{{ url('entries/'.$entry->id.'/edit') }}">Edit</a>
<form method="post" action="{{ url('entries/'.$entry->id) }}" onsubmit="return confirm('Delete this entry?')">
@csrf
@method('DELETE')
<button class="text-rose-600">Delete</button>
</form>
</div>
@include('break-history', ['session' => $entry])
@empty
<p class="text-slate-500 py-6 text-center">No completed entries today. Save a timer or tap Add time.</p>
@endforelse
</section>
@endsection
