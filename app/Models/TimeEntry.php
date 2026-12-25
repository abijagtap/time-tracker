<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimeEntry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime', 'paused_at' => 'datetime'];

    public function intervals()
    {
        return $this->hasMany(TimeBreak::class);
    }

    public function breaks()
    {
        return $this->intervals()->where('is_pause', false);
    }

    public function isBlocking(): bool
    {
        return ! $this->paused_at || $this->breaks->containsStrict('ended_at', null);
    }

    public function breakSeconds(): int
    {
        return $this->breaks->sum('duration_seconds');
    }

    public static function productivity(int $productive, int $breakSeconds): string
    {
        $total = $productive + $breakSeconds;

        return $total ? number_format(100 * $productive / $total, 1).'%' : '—';
    }

    public function elapsedSeconds(): int
    {
        return max(0, ($this->paused_at ?? $this->ended_at ?? now())->timestamp
            - $this->started_at->timestamp - $this->paused_seconds);
    }

    public function scopeCompleted($query)
    {
        return $query->where(fn ($q) => $q->where('is_manual', true)->orWhereNotNull('ended_at'));
    }

    public static function duration(int $seconds): string
    {
        return intdiv($seconds, 3600).'h '.intdiv($seconds % 3600, 60).'m';
    }
}
