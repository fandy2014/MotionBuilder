<?php

namespace Tests\Feature;

use App\Jobs\RenderVideo;
use App\Models\User;
use App\Models\Video;
use App\Services\Engine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class AvatarTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/avatar-'.Str::uuid();
        File::ensureDirectoryExists($this->dir.'/scripts', 0700);
        File::copy(dirname(base_path()).'/scripts/render-guard.py', $this->dir.'/scripts/render-guard.py');
        config(['studio.data' => $this->dir.'/private', 'studio.root' => $this->dir]);
        $this->owner = $this->account();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function account(): User
    {
        return User::create(['email' => Str::uuid().'@example.test', 'name' => 'Member', 'password' => 'password-test-123']);
    }

    private function clip(int $seconds = 1): UploadedFile
    {
        $path = $this->dir.'/clip.mp4';
        (new Process(['ffmpeg','-v','error','-y','-f','lavfi','-i','color=s=32x32:r=1','-t',(string)$seconds,'-c:v','mpeg4',$path]))->mustRun();
        return new UploadedFile($path, 'my video.mp4', 'video/mp4', null, true);
    }

    private function submit(): Video
    {
        $this->actingAs($this->owner)->post('/studio/avatar', ['video' => $this->clip(), 'animal' => 'dog', 'consent' => '1'])->assertSessionHasNoErrors()->assertRedirect();
        return Video::where('kind', 'avatar')->firstOrFail();
    }

    public function test_private_form_and_upload_validation_before_charge(): void
    {
        $this->get('/studio/avatar')->assertRedirect('/login');
        $this->actingAs($this->owner)->get('/studio/avatar')->assertOk()->assertSee('multipart/form-data');
        $this->postJson('/studio/avatar', ['animal'=>'fox'])->assertJsonValidationErrors(['animal','video','consent']);
        foreach ([$this->clip(61), UploadedFile::fake()->create('fake.mp4', 30000, 'video/mp4')] as $file) {
            $this->postJson('/studio/avatar', ['animal'=>'cat','consent'=>1,'video'=>$file])->assertJsonValidationErrors('video');
        }
        $this->assertDatabaseCount('videos', 0);
        $this->assertEquals(0, $this->owner->fresh()->free_used);
    }

    public function test_worker_publishes_only_for_owner_and_only_after_completion(): void
    {
        $this->owner->update(['free_used' => 3]);
        $v = $this->submit();
        $status = route('avatar.show', $v->id);
        $download = route('avatar.download', $v->id);
        $this->assertDatabaseCount('jobs', 1);
        $this->assertNull($v->charge);
        $this->assertEquals(3, $this->owner->fresh()->free_used);
        $this->get($download)->assertNotFound();
        $this->get($status)->assertOk()->assertSee('antri');
        config(['studio.root' => dirname(base_path())]);
        $worker = new RenderVideo($v->id, $v->payload['generation']);
        $worker->handle(app(Engine::class));
        $worker->failed(null);
        $this->assertEquals(3, $this->owner->fresh()->free_used);
        $this->get($download)->assertDownload();
        $this->actingAs($this->account())->get($status)->assertNotFound();
        $this->get($download)->assertNotFound();
        $this->getJson('/api/jobs')->assertExactJson([]);
        $this->get('/media/out/'.$v->id.'.mp4')->assertNotFound();
        $admin = $this->account();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get($download)->assertNotFound();
        $this->get('/media/out/'.$v->id.'.mp4')->assertNotFound();
    }

    public function test_quota_exhaustion_and_failed_job_cleanup_and_single_refund(): void
    {
        DB::table('studio_settings')->update(['video_quota_enabled'=>true, 'free_limit'=>1]);
        $v = $this->submit();
        $this->post('/studio/avatar', ['video'=>$this->clip(), 'animal'=>'cat','consent'=>1])->assertStatus(402);
        $this->assertDatabaseCount('jobs', 1);
        $this->assertCount(1, File::allFiles(config('studio.data')));
        $worker = new RenderVideo($v->id, $v->payload['generation']);
        try {
            $worker->handle(app(Engine::class)); // missing renderer
            $this->fail('Expected renderer failure');
        } catch (\Symfony\Component\Process\Exception\ProcessFailedException $e) {
            $worker->failed($e);
        }
        $this->owner->increment('free_used'); // unrelated use must survive duplicate failure notification
        $worker->failed(null);
        $this->assertEquals(1, $this->owner->fresh()->free_used);
        $this->assertSame('gagal', $v->fresh()->status);
        $this->assertCount(0, File::allFiles(config('studio.data')));
    }
}
