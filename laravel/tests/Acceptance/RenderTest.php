<?php

namespace Tests\Acceptance;

use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class RenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_to_database_queue_to_private_mp4(): void
    {
        $directory = sys_get_temp_dir().'/studio-render-'.Str::uuid();
        File::ensureDirectoryExists($directory, 0700);
        config(['studio.data' => $directory]);
        try {
            $admin = User::create(['name' => 'Admin test', 'email' => 'render-admin@example.test',
                'is_admin' => true, 'password' => Str::random(32)]);
            $member = User::create(['name' => 'Member test', 'email' => 'render-member@example.test',
                'password' => Str::random(32)]);
            $id = $this->actingAs($admin)->postJson('/api/render', [
                'project' => ['name' => 'Uji render', 'musicOn' => false, 'whooshOn' => false,
                    'scenes' => [['type' => 'judul', 'title' => 'Studio Animasi']]],
                'draft' => true,
            ])->assertOk()->json('id');
            $this->assertDatabaseHas('videos', ['id' => $id, 'status' => 'antri']);
            $this->assertDatabaseCount('jobs', 1);

            $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--tries' => 1, '--sleep' => 0])
                ->assertSuccessful();
            $this->assertDatabaseCount('failed_jobs', 0);
            $video = Video::findOrFail($id);
            $this->assertSame('selesai', $video->status);
            $url = $video->payload['url'];
            $file = $directory.'/out/'.$id.'.mp4';
            $probe = new Process(['ffprobe', '-v', 'error', '-select_streams', 'v:0', '-show_entries',
                'stream=codec_name,width,height,duration', '-of', 'json', $file]);
            $stream = json_decode($probe->mustRun()->getOutput(), true, flags: JSON_THROW_ON_ERROR)['streams'][0];
            $this->assertSame('h264', $stream['codec_name']);
            $this->assertGreaterThan(0, $stream['width']);
            $this->assertGreaterThanOrEqual(3, (float) $stream['duration']);

            $this->get($url)->assertOk();
            $this->get($url, ['Range' => 'bytes=0-7'])->assertStatus(206)
                ->assertHeader('Content-Range', 'bytes 0-7/'.filesize($file));
            $this->actingAs($member)->get($url)->assertNotFound();
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
