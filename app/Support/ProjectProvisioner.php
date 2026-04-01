<?php

namespace App\Support;

use App\Models\AlertRule;
use App\Models\Project;
use App\Models\ProjectKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProjectProvisioner
{
    public function create(string $name, ?string $description = null): Project
    {
        return DB::transaction(function () use ($name, $description) {
            $project = Project::create([
                'name' => $name,
                'slug' => $this->uniqueSlug($name),
                'description' => $description,
                'is_active' => true,
            ]);

            $project->keys()->create([
                'name' => 'Primary key',
                'key' => 'sentinel_'.Str::random(48),
                'is_active' => true,
            ]);

            $project->alertRules()->createMany([
                [
                    'name' => 'First seen issue',
                    'type' => AlertRule::TYPE_FIRST_SEEN,
                    'threshold' => null,
                    'window_hours' => 1,
                    'is_active' => true,
                ],
                [
                    'name' => '10 events in 1 hour',
                    'type' => AlertRule::TYPE_HOURLY_THRESHOLD,
                    'threshold' => config('sentinel.threshold_per_hour', 10),
                    'window_hours' => 1,
                    'is_active' => true,
                ],
            ]);

            return $project->load(['keys', 'alertRules']);
        });
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base !== '' ? $base : 'project';
        $suffix = 1;

        while (Project::where('slug', $slug)->exists()) {
            $suffix++;
            $slug = ($base !== '' ? $base : 'project').'-'.$suffix;
        }

        return $slug;
    }
}
