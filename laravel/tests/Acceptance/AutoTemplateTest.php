<?php
namespace Tests\Acceptance;
use App\Models\{User,Video};
use Illuminate\Foundation\Testing\{RefreshDatabase,TestCase};
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class AutoTemplateTest extends TestCase
{
    use RefreshDatabase;
    public function test_member_reviews_and_revises_a_private_narrated_template(): void
    {
        $data = sys_get_temp_dir().'/auto-'.bin2hex(random_bytes(8));
        mkdir($data,0700); config(['studio.data'=>$data]);
        try {
            $this->actingAs(User::create(['email'=>'test@example.test','name'=>'Maker','password'=>'fixture-password']))->get('/studio')->assertOk();
            $id = $this->postJson('/api/auto',['prompt'=>'Water turns to ice.', 'options'=>['engine'=>'remotion','provider'=>'claude','rate'=>0,'pitch'=>0,'music'=>'','review'=>true]])->assertOk()->json('id');
            $work = function () {
                $this->artisan('queue:work',['connection'=>'database','--once'=>true,'--sleep'=>0,'--tries'=>1])->assertSuccessful();
                $this->assertDatabaseCount('failed_jobs',0);
            };
            $work(); $v = Video::findOrFail($id); $this->assertSame('review',$v->status);
            $plan = $v->payload['plan']; $plan['scenes'][0]['narration']='Ice melts.';
            $this->postJson("/api/jobs/$id/plan",$plan)->assertOk();
            $check = function ($id) use ($work,$data) {
                $work(); $v=Video::findOrFail($id); $this->assertSame('selesai',$v->status);
                $this->get($v->payload['url'])->assertOk(); $file="$data/out/$id.mp4";
                $streams=(new Process(['ffprobe','-v','error','-show_entries','stream=codec_name','-of','csv=p=0',$file]))->mustRun()->getOutput();
                $this->assertStringContainsString('h264',$streams); $this->assertStringContainsString('aac',$streams);
                (new Process(['ffmpeg','-v','error','-xerror','-i',$file,'-f','null','-']))->mustRun();
            };
            $check($id); $plan['scenes'][0]['narration']='Ice floats.';
            $child=$this->postJson("/api/jobs/$id/revise",['plan'=>$plan])->assertOk()->json('id'); $check($child);
            $this->assertSame('Ice floats.',Video::findOrFail($child)->payload['plan']['scenes'][0]['narration']);
            $this->assertEquals(1,$v->fresh()->revisions_used);
        } finally { File::deleteDirectory($data); }
    }
}
