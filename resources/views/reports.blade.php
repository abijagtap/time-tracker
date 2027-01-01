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
<h2>Daily breakdown and saved sessions</h2>
<div class="flex gap-4 text-indigo-600 mb-4">
@foreach(['Today'=>$today,'This week'=>$week,'This month'=>$month] as $name=>$start)
<a href="{{ url('reports').'?from='.$start.'&to='.$today }}">{{ $name }}</a>
@endforeach
</div>
<form action="{{ url('reports') }}" class="report-range flex flex-wrap gap-3 items-end mb-6">
<label>From<input class="field" type="date" required name="from" value="{{ $from }}"></label>
<label>To<input class="field" type="date" required name="to" value="{{ $to }}"></label>
<button class="btn">Apply range</button>
</form>
<div class="overflow-x-auto">
<table class="w-full text-right tabular-nums text-sm">
<thead class="text-slate-500 whitespace-nowrap">
<tr>
    <th class="p-3 text-left">Date / Session</th>
    @foreach(['Study', 'Work', 'Productive', 'Break time', 'Breaks', 'Productivity', 'Actions'] as $heading)
        <th class="p-3">{{ $heading }}</th>
    @endforeach
</tr>
</thead>
@forelse($days as $day)
<tbody class="border-t">
    <tr class="bg-slate-50 font-bold">
        <th scope="rowgroup" class="text-left p-3 whitespace-nowrap">{{ $day->entry_date }}</th>
        @foreach(['study','work','combined','break_seconds'] as $key)
            <td class="p-3 whitespace-nowrap">{{ App\Models\TimeEntry::duration($day->$key) }}</td>
        @endforeach
        <td class="p-3">{{ $day->break_count }}</td>
        <td class="p-3">{{ App\Models\TimeEntry::productivity($day->combined, $day->break_seconds) }}</td>
        <td></td>
    </tr>
    @foreach($sessions[$day->entry_date] as $session)
        @php($duration = App\Models\TimeEntry::duration($session->duration_seconds))
        <tr class="border-t text-slate-600">
            <th scope="row" class="p-3 text-left font-normal">
                <div class="min-w-48 break-words">
                    <strong>{{ ucfirst($session->category) }}</strong>
                    &middot; {{ $session->is_manual ? 'Manual' : $session->started_at->format('g:i A') }}
                    <div>{{ $session->description }}</div>
                    @include('break-history')
                </div>
            </th>
            @foreach(['study','work'] as $category)
                <td class="p-3 whitespace-nowrap">{{ $session->category === $category ? $duration : '—' }}</td>
            @endforeach
            <td class="p-3 whitespace-nowrap">{{ $duration }}</td>
            <td class="p-3 whitespace-nowrap">{{ App\Models\TimeEntry::duration($session->breakSeconds()) }}</td>
            <td class="p-3">{{ $session->breaks->count() }}</td>
            <td class="p-3">{{ App\Models\TimeEntry::productivity($session->duration_seconds, $session->breakSeconds()) }}</td>
            <td class="p-3">
                <form class="flex justify-end gap-3 font-semibold" method="post" action="{{ url('entries/'.$session->id) }}" onsubmit="return confirm('Delete this entry?')">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="return_to" value="reports">
                    <input type="hidden" name="from" value="{{ $from }}">
                    <input type="hidden" name="to" value="{{ $to }}">
                    <input type="hidden" name="page" value="{{ $days->currentPage() }}">
                    <a class="text-indigo-600" href="{{ url('entries/'.$session->id.'/edit') }}">Edit</a>
                    <button class="text-rose-600">Delete</button>
                </form>
            </td>
        </tr>
    @endforeach
</tbody>
@empty
<tbody><tr><td class="text-center py-8" colspan="8">No completed entries in this range.</td></tr></tbody>
@endforelse
</table>
</div>
{{ $days->links() }}
<p class="text-sm text-slate-500">Productivity is saved work and study time divided by total time including breaks. Pauses are excluded from tracked time and productivity.</p>
</section>
@endsection
