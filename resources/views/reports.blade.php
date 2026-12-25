@extends('layout')
@section('title','Reports')
@section('content')
<header>Time overview<h1>Reports</h1><p>Compare your saved study and work hours.</p></header>
<div class="grid md:grid-cols-3 gap-5 mb-6">
@foreach($cards as $label=>$card)
<section class="panel">
<h2>{{ $label }}</h2>
@foreach(['study'=>'Study','work'=>'Work','break_seconds'=>'Break time','combined'=>'Productive time'] as $key=>$name)
<div class="flex justify-between gap-2 items-center py-3 {{ $loop->last?'border-t font-bold':'text-slate-600' }}">
<span>{{ $name }}</span>
<div class="text-right">{{ App\Models\TimeEntry::duration($card->$key) }}
<small class="block text-slate-500">{{ number_format($card->$key/3600,2) }} hrs</small></div>
</div>
@endforeach
<p>Recorded breaks <strong>{{ $card->break_count }}</strong></p>
<p>Productivity <strong>{{ App\Models\TimeEntry::productivity($card->combined, $card->break_seconds) }}</strong></p>
</section>
@endforeach
</div>
<section class="panel">
<h2>Daily breakdown</h2>
<div class="flex gap-4 text-indigo-600 mb-4">
@foreach(['Today'=>$today,'This week'=>$week,'This month'=>$month] as $name=>$start)
<a href="{{ url('reports').'?from='.$start.'&to='.$today }}">{{ $name }}</a>
@endforeach
</div>
<form action="{{ url('reports') }}" class="flex flex-wrap gap-3 items-end mb-6">
<label>From<input class="field" type="date" required name="from" value="{{ $from }}"></label>
<label>To<input class="field" type="date" required name="to" value="{{ $to }}"></label>
<button class="btn">Apply range</button>
</form>
<div class="overflow-x-auto">
<table class="w-full text-right whitespace-nowrap tabular-nums">
<thead class="text-slate-500 bg-slate-50"><tr><th class="text-left p-3">Date</th><th>Study</th><th>Work</th><th class="p-3">Productive</th><th>Break time</th><th class="p-3">Recorded breaks</th><th class="pl-3">Productivity</th></tr></thead>
<tbody>
@forelse($days as $day)
<tr class="border-t"><td class="text-left p-3">{{ $day->entry_date }}</td>
@foreach(['study','work','combined'] as $key)
<td class="{{ $loop->last?'p-3 font-bold':'pl-3' }}">{{ App\Models\TimeEntry::duration($day->$key) }}</td>
@endforeach
<td>{{ App\Models\TimeEntry::duration($day->break_seconds) }}</td>
<td class="p-3">{{ $day->break_count }}</td>
<td class="pl-3">{{ App\Models\TimeEntry::productivity($day->combined, $day->break_seconds) }}</td>
</tr>
@empty
<tr><td class="text-center py-8" colspan="7">No completed entries in this range.</td></tr>
@endforelse
</tbody>
</table>
</div>
<p class="text-sm text-slate-500">Productivity is saved work and study time divided by total time including breaks. Pauses are excluded from tracked time and productivity.</p>
</section>
<section class="panel mt-4">
<h2>Saved sessions</h2>
@forelse($sessions as $session)
<div class="border-t py-3 break-words">
<strong>{{ $session->is_manual ? $session->entry_date.' · Manual' : $session->started_at->format('M j, Y · g:i A') }} · {{ ucfirst($session->category) }}</strong> {{ $session->description }}
<p>{{ App\Models\TimeEntry::duration($session->duration_seconds) }} · <a class="text-indigo-600 font-semibold" href="{{ url('entries/'.$session->id.'/edit') }}">Edit</a></p>
@include('break-history')
</div>
@empty
<p>No saved sessions in this range.</p>
@endforelse
{{ $sessions->links() }}
</section>
@endsection
