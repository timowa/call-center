<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('incidents:recalculate-conditions {--apply : Save calculated conditions}', function () {
    $changed = 0;
    \App\Models\Incident::orderBy('id')->chunkById(100, function ($incidents) use (&$changed) {
        foreach ($incidents as $candidate) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($candidate, &$changed) {
                $incident = \App\Models\Incident::lockForUpdate()->findOrFail($candidate->id);
                $before = $incident->condition;
                $incident->updateCondition((bool) $this->option('apply'));
                if ($before !== $incident->condition) $changed++;
            });
        }
    });
    $this->info(($this->option('apply') ? 'Updated: ' : 'Would update: ').$changed);
})->purpose('Recalculate incident conditions from connected service reports');
