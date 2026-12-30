<?php

namespace App\Http\Controllers;

use App\Models\TimeBreak;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrackerController extends Controller
{
    private const FIELDS = ['category' => 'required|in:study,work', 'description' => 'nullable|string|max:255'];

    private function entries()
    {
        return TimeEntry::where('user_id', auth()->id());
    }

    private function active()
    {
        return $this->entries()->where('is_manual', false)->whereNull('ended_at');
    }

    public function dashboard()
    {
        $today = today()->toDateString();

        return view('dashboard', [
            'today' => $today,
            'timers' => $this->active()->with('breaks')->get()->keyBy('category'),
            'entries' => $this->entries()->with('breaks')->completed()->where('entry_date', $today)->latest('id')->get(),
        ]);
    }

    public function start(Request $request)
    {
        $data = $request->validate(self::FIELDS);

        return DB::transaction(function () use ($data) {
            User::lockForUpdate()->findOrFail(auth()->id());
            $timers = $this->active()->with('breaks')->get();
            foreach ($timers as $open) {
                if ($open->category === $data['category']) {
                    return redirect('/dashboard')->withErrors(['timer' => 'This timer is already open.']);
                }
                if ($open->isBlocking()) {
                    return $this->blocked($open, $data['category']);
                }
            }
            $now = now();
            TimeEntry::create($data + ['user_id' => auth()->id(), 'started_at' => $now, 'entry_date' => $now->toDateString()]);

            return redirect('/dashboard');
        });
    }

    private function finishInterval(TimeEntry $entry, ?TimeBreak $interval, $now): void
    {
        $seconds = max(0, $now->timestamp - $entry->paused_at->timestamp);
        $interval?->fill(['ended_at' => $now, 'duration_seconds' => $seconds])->save();
        $entry->paused_seconds += $seconds;
        $entry->paused_at = null;
    }

    private function blocked(TimeEntry $other, string $category)
    {
        return redirect('/dashboard')->withErrors([
            'timer' => ucfirst($other->category).($other->paused_at ? ' is on a break.' : ' is running.').' Pause or save it before switching to '.ucfirst($category).'.',
        ]);
    }

    public function timer(Request $request, int $id, string $action)
    {
        $details = $action === 'break' ? $request->validate([
            'category' => ['nullable', \Illuminate\Validation\Rule::in(TimeBreak::CATEGORIES)],
            'notes' => 'nullable|string|max:255',
        ]) : [];

        return DB::transaction(function () use ($id, $action, $details) {
            User::lockForUpdate()->findOrFail(auth()->id());
            $entry = $this->active()->lockForUpdate()->findOrFail($id);
            $other = $this->active()->where('id', '!=', $id)->first();
            if (in_array($action, ['resume', 'break'], true)) {
                if ($other?->isBlocking()) {
                    return $this->blocked($other, $entry->category);
                }
            }
            $now = now();
            if ($entry->paused_at) {
                $interval = $entry->intervals()->whereNull('ended_at')->first();
                $onBreak = $interval && ! $interval->is_pause;
                if (($action === 'break' && $onBreak) || ($action === 'pause' && ! $onBreak)) {
                    return redirect('/dashboard');
                }
                $this->finishInterval($entry, $interval, $now);
            }
            if (in_array($action, ['pause', 'break'], true)) {
                $entry->paused_at = $now;
                if ($action === 'break') {
                    $entry->breaks()->create($details + ['started_at' => $now, 'is_pause' => false]);
                }
            }

            if ($action === 'save') {
                $entry->ended_at = $now;
                $entry->duration_seconds = $entry->elapsedSeconds();
            }
            $entry->save();
            if ($action !== 'save') {
                return redirect('/dashboard');
            }

            return redirect('/dashboard')->with('status', 'Timer saved for '.$entry->entry_date);
        });
    }

    public function manual(Request $request)
    {
        $data = $request->validate(self::FIELDS + [
            'entry_date' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:today',
            'hours' => 'required|integer|between:0,24',
            'minutes' => 'required|integer|between:0,59',
        ]);
        $seconds = $data['hours'] * 3600 + $data['minutes'] * 60;
        if (! $seconds || $seconds > 86400) {
            return back()->withErrors(['hours' => 'Enter between one minute and 24 hours.'])->withInput();
        }
        unset($data['hours'],$data['minutes']);
        TimeEntry::create($data + ['user_id' => auth()->id(), 'duration_seconds' => $seconds, 'is_manual' => true]);

        return redirect('/dashboard')->with('status', 'Time added for '.$data['entry_date']);
    }

    public function edit(int $id)
    {
        $entry = $this->entries()->completed()->with('intervals')->findOrFail($id);

        return view('edit-entry', compact('entry'));
    }

    public function update(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $entry = $this->entries()->completed()->lockForUpdate()->findOrFail($id);
            $date = ['required', 'date_format:Y-m-d\TH:i:s,Y-m-d\TH:i', 'before_or_equal:now', 'after_or_equal:1970-01-02', 'before:2038-01-19'];
            $data = $request->validate(self::FIELDS + ['complete' => 'required|in:1'] + ($entry->is_manual ? [
                'entry_date' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:today',
                'duration' => ['required', 'regex:/^\d{1,2}:[0-5]\d:[0-5]\d$/'],
            ] : [
                'start' => $date, 'end' => $date,
                'legacy' => ['required', 'regex:/^\d{1,7}:[0-5]\d:[0-5]\d$/'],
                'rows' => 'sometimes|array',
                'rows.*.type' => 'required|in:break,pause,switch',
                'rows.*.start' => $date, 'rows.*.end' => $date,
                'rows.*.category' => ['nullable', \Illuminate\Validation\Rule::in(TimeBreak::CATEGORIES)],
                'rows.*.notes' => 'nullable|string|max:255',
            ]));
            $entry->category = $data['category'];
            $entry->description = $data['description'] ?? null;
            [$h, $m, $s] = explode(':', $data[$entry->is_manual ? 'duration' : 'legacy']);
            $seconds = $h * 3600 + $m * 60 + $s;

            if ($entry->is_manual) {
                if ($seconds < 1 || $seconds > 86400) {
                    return back()->withInput()->withErrors(['duration' => 'Enter a duration from 00:00:01 to 24:00:00.']);
                }
                $entry->entry_date = $data['entry_date'];
                $entry->duration_seconds = $seconds;
            } else {
                $entry->started_at = $data['start'];
                $entry->ended_at = $data['end'];
                $entry->entry_date = $entry->started_at->toDateString();
                $cursor = $entry->started_at;
                $intervals = [];
                foreach (collect($data['rows'] ?? [])->sortBy('start') as $row) {
                    $start = \Illuminate\Support\Carbon::parse($row['start']);
                    $end = \Illuminate\Support\Carbon::parse($row['end']);
                    if ($start < $cursor || $end < $start || $end > $entry->ended_at) {
                        return back()->withInput()->withErrors(['rows' => 'Keep breaks and pauses inside the session, in time order and without overlaps.']);
                    }
                    $duration = $end->timestamp - $start->timestamp;
                    $seconds += $duration;
                    $intervals[] = [
                        'started_at' => $start, 'ended_at' => $end, 'duration_seconds' => $duration,
                        'is_pause' => $row['type'] !== 'break', 'is_switch' => $row['type'] === 'switch',
                        'notes' => $row['notes'] ?? null,
                        'category' => $row['type'] === 'break' ? ($row['category'] ?? null) : null,
                    ];
                    $cursor = $end;
                }
                if ($entry->ended_at->timestamp - $entry->started_at->timestamp < $seconds) {
                    return back()->withInput()->withErrors(['end' => 'Session length must cover all breaks and pauses.']);
                }
                $entry->paused_seconds = $seconds;
                $entry->duration_seconds = $entry->elapsedSeconds();
                $entry->intervals()->delete();
                $entry->intervals()->createMany($intervals);
            }
            $entry->save();

            return redirect('/reports?from='.$entry->entry_date.'&to='.$entry->entry_date)->with('status', 'Session updated.');
        });
    }

    public function delete(Request $request, int $id)
    {
        $this->entries()->completed()->findOrFail($id)->delete();

        if ($request->input('return_to') === 'reports') {
            return redirect()->to(url('reports').'?'.http_build_query($request->only('from', 'to', 'page')))
                ->with('status', 'Entry deleted.');
        }

        return redirect('/dashboard')->with('status', 'Entry deleted.');
    }

    private function totals($from, $to)
    {
        return $this->entries()->completed()->whereBetween('entry_date', [$from, $to])
            ->selectRaw("COALESCE(SUM(CASE WHEN category='study' THEN duration_seconds ELSE 0 END),0) AS study,
                         COALESCE(SUM(CASE WHEN category='work' THEN duration_seconds ELSE 0 END),0) AS work,
                         COALESCE(SUM(duration_seconds),0) AS combined,
                         COALESCE(SUM((SELECT SUM(duration_seconds) FROM time_breaks WHERE time_entry_id = time_entries.id AND is_pause = 0)),0) AS break_seconds,
                         COALESCE(SUM((SELECT COUNT(*) FROM time_breaks WHERE time_entry_id = time_entries.id AND is_pause = 0)),0) AS break_count");
    }

    public function reports(Request $request)
    {
        $request->validate([
            'from' => 'required_with:to|date_format:Y-m-d',
            'to' => 'required_with:from|date_format:Y-m-d|after_or_equal:from',
        ]);
        $today = today()->toDateString();
        $month = today()->startOfMonth()->toDateString();
        $week = today()->startOfWeek(1)->toDateString();
        $cards = [];
        foreach (['Today' => $today, 'This week' => $week, 'This month' => $month] as $label => $start) {
            $cards[$label] = $this->totals($start, $today)->first();
        }
        $from = $request->input('from', $month);
        $to = $request->input('to', $today);
        $days = $this->totals($from, $to)->addSelect('entry_date')->groupBy('entry_date')
            ->orderByDesc('entry_date')->paginate(15)->withQueryString();

        if ($days->currentPage() > $days->lastPage()) {
            return redirect($days->url($days->lastPage()))->with('status', session('status'));
        }

        $sessions = $this->entries()->completed()->whereIn('entry_date', $days->pluck('entry_date'))
            ->with('breaks')->latest('id')->get()->groupBy('entry_date');

        return view('reports', compact('cards', 'days', 'from', 'to', 'today', 'week', 'month', 'sessions'));
    }
}
