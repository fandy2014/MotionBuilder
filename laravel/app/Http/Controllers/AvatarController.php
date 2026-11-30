<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Video;
use App\Services\AnimalAvatar;
use App\Services\Credits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class AvatarController
{
    public function create(Request $request)
    {
        return view('avatar', ['video' => null, 'recent' => $this->owned($request)->latest()->limit(20)->get(),
            'metered' => Credits::quota($request->user())['remaining'] !== null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['animal'=>'required|string|in:cat,dog', 'consent'=>'required|accepted',
            'video'=>['bail','required','file','max:'.AnimalAvatar::MAX_KIB,'mimetypes:video/mp4,video/quicktime']]);
        $file = $request->file('video');
        $seconds = AnimalAvatar::duration($file->getRealPath());
        $dir = null;
        try {
            $video = DB::transaction(function () use ($request, $data, $file, $seconds, &$dir) {
                $user = User::lockForUpdate()->findOrFail($request->user()->id);
                $video = VideoController::store($user->id, 'avatar', ['name'=>'Avatar '.($data['animal'] === 'cat' ? 'kucing' : 'anjing'),
                    'animal'=>$data['animal'], 'duration'=>$seconds, 'consented_at'=>now()->toIso8601String()], Credits::reserve($user));
                $dir = AnimalAvatar::directory($video->id);
                File::ensureDirectoryExists($dir, 0700);
                $file->move($dir, 'input');
                return $video;
            });
        } catch (\Throwable $error) {
            if ($dir !== null) {
                File::deleteDirectory($dir);
            }
            throw $error;
        }
        return redirect()->route('avatar.show', $video->id);
    }

    private function owned(Request $request)
    {
        return Video::where('user_id', $request->user()->id)->where('kind', 'avatar');
    }

    public function show(Request $request, string $id)
    {
        return response()->view('avatar', ['video'=>$this->owned($request)->findOrFail($id)], 200, ['Cache-Control'=>'private, no-store']);
    }

    public function download(Request $request, string $id)
    {
        $video = $this->owned($request)->where('status', 'selesai')->findOrFail($id);
        $path = config('studio.data').'/out/'.$video->id.'.mp4';
        abort_unless(is_file($path), 404);
        return response()->download($path, 'avatar-'.$id.'.mp4', ['Content-Type'=>'video/mp4',
            'Cache-Control'=>'private, no-store', 'X-Content-Type-Options'=>'nosniff'])->setPrivate();
    }
}
