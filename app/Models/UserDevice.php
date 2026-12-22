<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// One logged-in device of a user. See App\Support\DeviceSessions.
class UserDevice extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'token', 'ip_address', 'user_agent', 'logged_in_at', 'last_seen_at'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'logged_in_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Seen within the session lifetime - older ones have timed out.
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('last_seen_at', '>=', now()->subMinutes((int) config('session.lifetime', 120)));
    }

    // "Chrome on Windows", "Safari on iPhone"...
    public function label(): string
    {
        $ua = (string) $this->user_agent;

        $browser = match (true) {
            str_contains($ua, 'Edg/')                                   => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera')     => 'Opera',
            str_contains($ua, 'SamsungBrowser')                         => 'Samsung Internet',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS')  => 'Chrome',
            str_contains($ua, 'Safari/')                                => 'Safari',
            default                                                     => 'Browser',
        };

        $os = match (true) {
            str_contains($ua, 'iPhone')                                 => 'iPhone',
            str_contains($ua, 'iPad')                                   => 'iPad',
            str_contains($ua, 'Android')                                => 'Android',
            str_contains($ua, 'Windows')                                => 'Windows',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'CrOS')                                   => 'ChromeOS',
            str_contains($ua, 'Linux')                                  => 'Linux',
            default                                                     => null,
        };

        return $ua === '' ? 'Unknown device' : ($os ? "{$browser} on {$os}" : $browser);
    }

    public function icon(): string
    {
        $ua = (string) $this->user_agent;

        return match (true) {
            str_contains($ua, 'iPad')                                   => 'bi-tablet',
            str_contains($ua, 'Mobile') || str_contains($ua, 'Android') => 'bi-phone',
            default                                                     => 'bi-laptop',
        };
    }
}
