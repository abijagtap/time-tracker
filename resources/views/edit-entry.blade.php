@extends('layout')
@section('title','Edit time')
@section('content')
@php
    $clock = fn ($n) => sprintf('%02d:%02d:%02d', intdiv($n,3600), intdiv($n%3600,60), $n%60);
    $format = 'Y-m-d\TH:i:s';
    $legacy = $entry->paused_seconds - $entry->intervals->sum('duration_seconds');
    $rows = $entry->intervals->sortBy('started_at')->values()->map(fn ($item) => [
        'type' => $item->is_switch ? 'switch' : ($item->is_pause ? 'pause' : 'break'),
        'start' => $item->started_at->format($format), 'end' => $item->ended_at->format($format),
        'category' => $item->category, 'notes' => $item->notes,
    ]);
@endphp
<header><h1>Edit {{ $entry->is_manual ? 'manual entry' : 'session' }}</h1></header>
<form id="editor" class="panel space-y-5" method="post" action="{{ url('entries/'.$entry->id) }}">
@csrf
@method('PATCH')
<div class="grid sm:grid-cols-2 gap-4">
<label>Category<select class="field" name="category">
@foreach(['study','work'] as $type)
<option value="{{ $type }}" @selected(old('category',$entry->category)===$type)>{{ ucfirst($type) }}</option>
@endforeach
</select></label>
<label>Description<input class="field" name="description" placeholder="What did you work on?" maxlength="255" value="{{ old('description',$entry->description) }}"></label>
@if($entry->is_manual)
<label>Date<input class="field" type="date" required name="entry_date" max="{{ today()->toDateString() }}" value="{{ old('entry_date',$entry->entry_date) }}"></label>
<label>Duration (HH:MM:SS)<input class="field" required name="duration" placeholder="01:30:00" value="{{ old('duration',$clock($entry->duration_seconds)) }}"></label>
@else
<label>Started<input class="field" required name="start" type="datetime-local" step="1" value="{{ old('start',$entry->started_at->format($format)) }}"></label>
<label>Ended<input class="field" required name="end" type="datetime-local" step="1" value="{{ old('end',$entry->ended_at->format($format)) }}"></label>
@endif
</div>
@unless($entry->is_manual)
<h2>Breaks and pauses</h2>
<p>On hold means you switched timers. This time is excluded from this session’s productive time and break totals.</p>
<p>To move extra break time to a pause, shorten the break by changing its end time, then select “Move remainder to pause”.</p>
<div id="intervals" class="space-y-4"></div>
<template id="interval">
<fieldset class="border rounded-xl p-4 grid sm:grid-cols-2 gap-3">
<label>Type<select class="field" data-key="type"><option value="break">Break</option><option value="pause">Pause</option><option value="switch">On hold</option></select></label>
<label>Break category<select class="field" data-key="category"><option value="">Optional</option>
@foreach(App\Models\TimeBreak::CATEGORIES as $type)
<option>{{ $type }}</option>
@endforeach
</select></label>
<label>From<input class="field" data-key="start" required type="datetime-local" step="1"></label>
<label>Until<input class="field" data-key="end" required type="datetime-local" step="1"></label>
<label>Notes<input class="field" data-key="notes" placeholder="Optional break note" maxlength="255"></label>
<div class="flex flex-wrap gap-3 items-center">
<button type="button" class="text-indigo-600" data-split>Move remainder to pause</button>
<button type="button" class="text-rose-600" data-remove>Remove</button>
</div>
</fieldset>
</template>
<button type="button" class="soft" id="add">+ Add break or pause</button>
<input type="hidden" name="legacy" value="{{ $clock(max(0,$legacy)) }}">
<output class="block font-semibold tabular-nums" id="preview"></output>
<script>
const editor = document.getElementById('editor');
const list = document.getElementById('intervals');
const stamp = value => Date.parse(value + 'Z') / 1000;
const duration = n => [Math.floor(n/3600),Math.floor(n/60)%60,n%60].map(x=>String(x).padStart(2,'0')).join(':');
let index = 0;
function preview() {
    const [h,m,s] = editor.elements.legacy.value.split(':').map(Number);
    let pauses = h*3600 + m*60 + s, breaks = 0, held = 0;
    const span = stamp(editor.elements.end.value) - stamp(editor.elements.start.value);
    for (const row of list.children) {
        const field = key => row.querySelector('[data-key="'+key+'"]').value;
        const seconds = stamp(field('end')) - stamp(field('start'));
        if (field('type') === 'pause') pauses += seconds;
        else if (field('type') === 'switch') held += seconds;
        else breaks += seconds;
        row.querySelector('[data-split]').hidden = field('type') !== 'break';
        row.querySelector('[data-key="category"]').disabled = field('type') !== 'break';
    }
    const productive = span - breaks - pauses - held;
    document.getElementById('preview').textContent = Math.min(productive,breaks,pauses,held) >= 0
        ? 'Productive '+duration(productive)+' · Breaks '+duration(breaks)
        : 'Check the dates and durations.';
}
function addRow(values) {
    const row = document.getElementById('interval').content.firstElementChild.cloneNode(true);
    for (const input of row.querySelectorAll('[data-key]')) {
        const key = input.dataset.key;
        input.name = 'rows['+index+']['+key+']';
        input.value = values[key] ?? '';
    }
    index++;
    row.querySelector('[data-remove]').onclick = () => {row.remove(); preview()};
    row.querySelector('[data-split]').onclick = () => {
        const end = row.querySelector('[data-key="end"]').value;
        if (!(stamp(end) < stamp(values.end))) {
            const message = document.createElement('div');
            message.setAttribute('role','alert');
            message.className = 'text-rose-700';
            message.textContent = 'Choose an earlier break end time first.';
            row.querySelector('[role="alert"]')?.remove();
            row.append(message);
            styleNotice(message);
            return;
        }
        const pause = addRow({type:'pause',start:end,end:values.end});
        values.end = end;
        row.after(pause);
    };
    list.append(row);
    preview();
    return row;
}
const savedRows = {{ Illuminate\Support\Js::from(old('complete') ? old('rows', []) : $rows) }};
Object.values(savedRows).forEach(addRow);
document.getElementById('add').onclick = () => addRow({type:'break',start:editor.elements.start.value,end:editor.elements.end.value});
editor.addEventListener('input',preview);
preview();
editor.dataset.ready = '1';
</script>
@endunless
<input type="hidden" name="complete" value="1">
<div class="flex gap-4 items-center"><button class="btn" id="save-edit" disabled>Save changes</button>
<a href="{{ url('dashboard') }}">Cancel</a></div>
</form>
<script>
if (!document.getElementById('intervals') || document.getElementById('editor').dataset.ready) {
    document.getElementById('save-edit').disabled = false;
}
</script>
@endsection
