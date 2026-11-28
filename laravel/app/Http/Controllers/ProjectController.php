<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProjectController
{
    private function project(Request $r, string $prefix = ''): array
    {
        $r->validate([$prefix.'name' => 'nullable|string|max:200', $prefix.'scenes' => 'required|array|min:1|max:60',
            $prefix.'scenes.*' => 'array', $prefix.'scenes.*.narration' => 'nullable|string|max:2000',
            $prefix.'scenes.*.labels' => 'sometimes|array|max:100', $prefix.'scenes.*.cards' => 'sometimes|array|max:100']);
        $project = $prefix ? $r->input('project') : $r->all();
        foreach ($project['scenes'] as $scene) {
            $image = $scene['image'] ?? '';
            abort_if($image && (!is_string($image) || !str_starts_with($image, '/media/uploads/') || !MediaController::accessible($r->user(), $image)), 422, 'Gambar tidak tersedia.');
            foreach (['hit','sfx'] as $field) {
                $url = $scene[$field] ?? '';
                abort_if($url && (!is_string($url) || !preg_match('~^/media/sfx/[\w-]+\.wav$~D', $url)), 422, 'Efek suara tidak valid.');
            }
        }
        return $project;
    }

    public function index()
    {
        return DB::table('projects')->latest('updated_at')->get()->map(function ($row) {
            $p = json_decode($row->payload, true);
            return ['id' => $row->id, 'name' => $p['name'] ?? 'Video', 'updated' => $p['_updated'] ?? 0];
        });
    }

    public function show(string $id)
    {
        return json_decode(DB::table('projects')->where('id', $id)->firstOrFail()->payload, true);
    }

    public function save(Request $r)
    {
        $p = $this->project($r);
        $id = $p['_id'] ?? (string) Str::ulid();
        abort_unless(is_string($id) && preg_match('/^[a-zA-Z0-9-]{1,64}$/D', $id), 422, 'ID proyek tidak valid.');
        $p['_id'] = $id;
        $p['_updated'] = now()->getTimestampMs();
        DB::table('projects')->upsert([['id' => $id, 'user_id' => $r->user()->id, 'payload' => json_encode($p, JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now()]], ['id'], ['payload','updated_at']);
        return ['id' => $id];
    }

    public function destroy(string $id)
    {
        DB::table('projects')->where('id', $id)->delete();
        return ['ok' => true];
    }

    public function render(Request $r)
    {
        $p = $this->project($r, 'project.');
        return DB::transaction(fn () => ['id' => VideoController::store($r->user()->id, 'manual', [
            'name' => $p['name'] ?? 'Video', 'draft' => $r->boolean('draft'), 'project' => $p,
        ])->id]);
    }
}
