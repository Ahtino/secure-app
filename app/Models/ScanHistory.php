<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ScanHistory extends Model
{
    // Only created_at exists on this table.
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'scan_type', 'target_description',
        'risk_level', 'risk_score', 'scan_result',
    ];

    protected function casts(): array
    {
        return ['scan_result' => 'array'];
    }

    /** Converts the link checker's tone (danger/warning/secondary) to low/medium/high. */
    public static function levelFromTone(string $tone): string
    {
        return ['danger' => 'high', 'warning' => 'medium'][$tone] ?? 'low';
    }

    /**
     * Save a short history row. Logging must never break a scan,
     * so any database error is swallowed.
     */
    public static function record(string $type, string $target, string $level, int $score, array $summary = []): void
    {
        try {
            static::create([
                'scan_type'          => $type,
                'target_description' => Str::limit($target, 250, '...'),
                'risk_level'         => strtolower($level),
                'risk_score'         => max(0, min(100, $score)),
                'scan_result'        => $summary,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
