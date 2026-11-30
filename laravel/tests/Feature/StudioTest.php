<?php

namespace Tests\Feature;

use App\Jobs\RenderVideo;
use App\Models\User;
use App\Models\Video;
use App\Services\Credits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class StudioTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $email, bool $admin = false): User
    {
        return User::create(['email' => $email, 'name' => 'Studio', 'password' => 'password-test-123', 'is_admin' => $admin]);
    }

    public function test_studio_uses_bundled_audio_on_first_run_and_prefers_imported_audio(): void
    {
        $dir = sys_get_temp_dir().'/studio-sound-'.Str::uuid();
        config(['studio.data' => $dir]);
        $url = '/media/sfx/sfx-pop.wav';
        $this->get($url)->assertRedirect('/login');
        $this->actingAs($this->account('audio@example.test'));
        $this->assertSame(config('studio.root').'/data/sfx/sfx-pop.wav',
            $this->get($url)->assertOk()->baseResponse->getFile()->getPathname());

        try {
            File::ensureDirectoryExists($dir.'/sfx', 0700);
            File::put($dir.'/sfx/sfx-pop.wav', 'audio yang diimpor');
            $this->assertSame($dir.'/sfx/sfx-pop.wav',
                $this->get($url)->assertOk()->baseResponse->getFile()->getPathname());
            $this->get('/media/sfx/tidak-tersedia.wav')->assertNotFound();
        } finally {
            File::deleteDirectory($dir);
        }
    }

    public function test_registration_and_separate_dashboards(): void
    {
        $this->get('/studio')->assertRedirect('/login');
        $this->post('/register', ['name' => 'Rani', 'email' => 'RANI@example.test', 'password' => 'password-test-123',
            'password_confirmation' => 'password-test-123', 'is_admin' => true])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Dashboard member');
        $this->get('/admin')->assertForbidden();
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['email' => 'rani@example.test','password' => 'password-test-123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs(User::firstOrFail());
        $this->actingAs($this->account('admin@example.test', true))->get('/dashboard')->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->get('/admin/members')->assertSee('rani@example.test');
    }

    public function test_members_can_queue_more_than_three_videos_with_an_exhausted_account(): void
    {
        $member = $this->account('unlimited@example.test');
        $member->update(['free_used' => 3]);
        $this->actingAs($member)->get('/dashboard')->assertOk()->assertSeeText('Tanpa batas');
        $this->getJson('/api/quota')->assertJsonPath('admin', false)->assertJsonPath('limit', null)
            ->assertJsonPath('remaining', null);
        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/api/auto', ['prompt' => "Naskah video ke-$i"])->assertOk();
        }
        $this->assertDatabaseCount('jobs', 4);
        $this->assertDatabaseCount('videos', 4);
        $this->assertSame(0, Video::whereNotNull('charge')->count());
        $this->assertSame(3, $member->fresh()->free_used);
        $this->assertSame(0, $member->fresh()->bonus_used);
        $this->get('/admin')->assertForbidden();

        $member->update(['bonus' => 2, 'monthly_limit' => 1, 'period_used' => 1, 'period_key' => now('Asia/Jakarta')->format('Y-m'),
            'sub_until' => now()->addMonth()]);
        $this->postJson('/api/auto', ['prompt' => 'Naskah berikutnya'])->assertOk();
        $this->getJson('/api/quota')->assertJsonPath('subscribed', true)->assertJsonPath('remaining', null);
        $this->assertSame(1, $member->fresh()->period_used);
        $this->assertSame(0, $member->fresh()->bonus_used);
    }

    public function test_episodes_inherit_settings_and_continue_without_a_video_limit(): void
    {
        $owner = $this->account('series@example.test');
        $other = $this->account('other-series@example.test');
        $source = Video::create(['id' => 'legacy-reef', 'root_id' => 'legacy-reef', 'user_id' => $owner->id,
            'kind' => 'auto', 'status' => 'selesai', 'payload' => ['id' => 'legacy-reef', 'name' => 'Terumbu karang',
                'options' => ['ratio' => '9:16', 'music' => 'ceria', 'subtitles' => false, 'review' => true]]]);
        $url = "/api/jobs/{$source->id}/episodes";
        $input = ['title' => 'Rumah ikan kecil', 'prompt' => 'Ikan kecil berlindung di celah karang.', 'requestKey' => str_repeat('a', 32)];
        $this->actingAs($other)->postJson($url, $input)->assertNotFound();
        $source->update(['status' => 'review']);
        $this->actingAs($owner)->getJson('/api/jobs')->assertJsonPath('0.canContinueSeries', false);
        $this->actingAs($owner)->postJson($url, $input)->assertConflict();
        $source->update(['status' => 'selesai']);
        $this->getJson('/api/jobs')->assertJsonPath('0.canContinueSeries', true);
        $response = $this->postJson($url, $input)->assertOk()->assertJsonPath('number', 2)->json();
        $this->postJson($url, $input)->assertExactJson($response);
        $this->assertDatabaseCount('jobs', 1);
        $this->assertSame(0, $owner->fresh()->free_used);
        $video = Video::findOrFail($response['id']);
        $this->assertSame($video->id, $video->root_id);
        $this->assertSame($source->id, $video->payload['series']['from']);
        $this->assertSame('9:16', $video->payload['options']['ratio']);
        $this->assertSame('ceria', $video->payload['options']['music']);
        $this->assertFalse($video->payload['options']['subtitles']);
        $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--sleep' => 0, '--tries' => 1])->assertSuccessful();
        $video->refresh();
        $this->assertSame('review', $video->status);
        $this->assertSame($input['title'], $video->payload['plan']['title']);
        $this->assertSame($input['prompt'], $video->payload['plan']['scenes'][0]['narration']);
        $video->update(['status' => 'selesai']);
        $revision = $this->postJson("/api/jobs/{$video->id}/revise", ['plan' => $video->payload['plan']])->assertOk()->json('id');
        $revised = Video::findOrFail($revision);
        $this->assertSame(2, $revised->payload['series']['number']);
        $revised->update(['status' => 'selesai']);
        $next = $this->postJson("/api/jobs/$revision/episodes", $input)->assertOk()->assertJsonPath('number', 3)->json('id');
        $this->assertSame($source->id, Video::findOrFail($next)->payload['series']['id']);
        $this->assertSame(0, $owner->fresh()->free_used);
        $this->postJson($url, array_merge($input, ['requestKey' => str_repeat('b', 32)]))->assertOk()->assertJsonPath('number', 4);
        $this->postJson($url, array_merge($input, ['requestKey' => str_repeat('c', 32)]))->assertOk()->assertJsonPath('number', 5);
        $this->postJson($url, $input)->assertExactJson($response);
    }

    public function test_split_series_reserves_the_whole_batch_once_and_keeps_reviewed_scripts(): void
    {
        $owner = $this->account('split@example.test');
        $this->actingAs($owner);
        $batch = ['name' => 'Di bawah tanah', 'requestKey' => str_repeat('b', 32),
            'options' => ['review' => true, 'ratio' => '9:16'],
            'episodes' => [
                ['title' => 'Mata bor', 'prompt' => 'Mata bor mulai berputar. Tanah terlepas.'],
                ['title' => 'Jalur tanah', 'prompt' => 'Material bergerak ke belakang lewat konveyor.'],
            ]];
        DB::table('studio_settings')->where('id', 1)->update(['video_quota_enabled' => true, 'free_limit' => 1]);
        $this->postJson('/api/series', $batch)->assertStatus(402);
        $this->assertSame(0, $owner->fresh()->free_used);
        $this->assertDatabaseCount('videos', 0);
        $this->assertDatabaseCount('jobs', 0);
        DB::table('studio_settings')->where('id', 1)->update(['free_limit' => 2]);
        $ids = $this->postJson('/api/series', $batch)->assertOk()->assertJsonCount(2, 'ids')->json('ids');
        $this->postJson('/api/series', $batch)->assertExactJson(['ids' => $ids]);
        $this->assertSame(2, $owner->fresh()->free_used);
        $this->assertDatabaseCount('jobs', 2);
        $seriesId = Video::findOrFail($ids[0])->payload['series']['id'];
        foreach ($ids as $index => $id) {
            $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--sleep' => 0, '--tries' => 1])->assertSuccessful();
            $video = Video::findOrFail($id);
            $this->assertSame($id, $video->root_id);
            $this->assertSame('review', $video->status);
            $this->assertSame($index + 1, $video->payload['series']['number']);
            $this->assertSame($seriesId, $video->payload['series']['id']);
            $this->assertSame('9:16', $video->payload['options']['ratio']);
            $this->assertSame($batch['episodes'][$index]['title'], $video->payload['plan']['title']);
            $this->assertSame($batch['episodes'][$index]['prompt'], implode(' ', array_column($video->payload['plan']['scenes'], 'narration')));
        }
    }

    public function test_member_cannot_read_modify_or_download_another_members_video(): void
    {
        $member = $this->account('a@example.test');
        $other = $this->account('b@example.test');
        $id = $this->actingAs($member)->postJson('/api/auto', ['prompt' => 'Animasi air laut'])->assertOk()->json('id');
        $this->assertDatabaseCount('jobs', 1);
        $this->actingAs($other)->getJson('/api/jobs')->assertExactJson([]);
        $this->deleteJson('/api/jobs/'.$id)->assertNotFound();
        $this->postJson('/api/jobs/'.$id.'/revise')->assertNotFound();
        $this->postJson('/api/jobs/'.$id.'/plan')->assertNotFound();
        $this->get('/media/out/'.$id.'.mp4')->assertNotFound();
        $this->getJson('/api/admin/stats')->assertForbidden();
        DB::table('media_assets')->insert(['user_id' => $member->id, 'path' => '/media/uploads/u/asset.png']);
        $this->postJson('/api/auto', ['prompt' => 'Animasi air laut', 'options' => ['logo' => '/media/uploads/u/asset.png']])->assertUnprocessable();
        $this->assertDatabaseCount('videos', 1);
    }

    public function test_quota_refund_is_idempotent_and_voucher_is_single_use(): void
    {
        $member = $this->account('member@example.test');
        $admin = $this->account('admin@example.test', true);
        $this->actingAs($admin)->postJson('/api/admin/config', ['videoQuotaEnabled' => true, 'freeLimit' => 1])->assertOk();
        $code = $this->postJson('/api/admin/vouchers', ['videos' => 2, 'maxUses' => 1])->assertOk()->json('codes.0');
        $this->actingAs($member)->postJson('/api/auto', ['prompt' => 'Siklus air'])->assertOk();
        $this->postJson('/api/auto', ['prompt' => 'Siklus air'])->assertStatus(402);
        $video = Video::firstOrFail();
        $worker = new RenderVideo($video->id, $video->payload['generation']);
        $worker->failed(null);
        $worker->failed(null);
        $this->assertSame(1, Credits::quota($member->fresh())['remaining']);
        $this->postJson('/api/redeem', ['code' => $code])->assertOk();
        $this->postJson('/api/redeem', ['code' => $code])->assertConflict();
        $this->actingAs($this->account('other@example.test'))->postJson('/api/redeem', ['code' => $code])->assertConflict();
        $this->assertSame(3, Credits::quota($member->fresh())['remaining']);
        $this->actingAs($admin)->postJson('/api/admin/config', ['videoQuotaEnabled' => false])->assertOk();
        $this->actingAs($member)->getJson('/api/quota')->assertJsonPath('remaining', null);
    }

    public function test_monthly_plan_changes_and_refunds_across_month_boundary(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 20));
        DB::table('studio_settings')->where('id', 1)->update(['video_quota_enabled' => true]);
        $user = $this->account('member@example.test');
        $this->actingAs($this->account('admin@example.test', true))->post('/admin/members/'.$user->id.'/subscription',
            ['monthly_limit' => 1, 'sub_until' => '2026-11-30'])->assertRedirect();
        $id = $this->actingAs($user->fresh())->postJson('/api/auto', ['prompt' => 'Siklus air'])->assertOk()->json('id');
        $this->travelTo(now()->setDate(2026, 11, 2));
        $this->postJson('/api/auto', ['prompt' => 'Siklus air'])->assertOk();
        $v = Video::findOrFail($id);
        (new RenderVideo($id, $v->payload['generation']))->failed(null);
        $this->assertSame(0, Credits::quota($user->fresh())['remaining']);
        $this->travelTo(now()->setDate(2026, 12, 2));
        $this->assertSame(3, Credits::quota($user->fresh())['remaining']);
    }

    public function test_snapshot_import_and_explicit_device_link_are_repeatable(): void
    {
        $temp = sys_get_temp_dir().'/studio-'.Str::uuid();
        $src = $temp.'/snapshot';
        $dest = $temp.'/studio';
        config(['studio.data' => $dest]);
        $admin = $this->account('admin@example.test', true);
        $member = $this->account('member@example.test');
        try {
            File::ensureDirectoryExists($src.'/out');
            file_put_contents($src.'/out/old.mp4','fixture');
            file_put_contents($src.'/out/older.mp4','older video');
            file_put_contents($src.'/stats.jsonl', json_encode(['id' => 'older','title' => 'Sebelum 100 terakhir',
                'device' => 'deviceA','kind' => 'auto','status' => 'selesai','created' => 500,'finished' => 900]));
            file_put_contents($src.'/config.json', '{"freeLimit":3,"password":"ignored"}');
            file_put_contents($src.'/jobs.json', '[{"id":"old","device":"deviceA","kind":"auto","status":"selesai","name":"Arsip","created":1000,"url":"/media/out/old.mp4"}]');
            file_put_contents($src.'/usage.json', '{"devices":{"deviceA":2},"bonus":{"deviceA":1}}');
            file_put_contents($src.'/vouchers.json', '{"V-LAMA":{"videos":1,"maxUses":3,"usedBy":["deviceA"],"created":1000}}');
            for ($i = 0; $i < 2; $i++) {
                $this->artisan('studio:import', ['source'=>$src,'admin'=>$admin->email])->assertSuccessful();
            }
            $this->assertDatabaseCount('videos', 2);
            $this->assertFileDoesNotExist($dest.'/config.json');
            $this->actingAs($member)->get('/media/out/old.mp4')->assertNotFound();
            for ($i = 0; $i < 2; $i++) {
                $this->artisan('studio:link-device', ['owner'=>hash('sha256','deviceA'),'email'=>$member->email])->assertSuccessful();
            }
            $this->get('/media/out/old.mp4')->assertOk();
            $this->get('/media/out/older.mp4')->assertOk();
            $this->get('/media/out/older.mp4', ['Range' => 'bytes=0-3'])
                ->assertStatus(206)->assertHeader('Content-Range', 'bytes 0-3/11');
            $this->actingAs($this->account('different@example.test'))->get('/media/out/older.mp4')->assertNotFound();
            $this->actingAs($member);
            $this->assertNull(Credits::quota($member->fresh())['remaining']);
            $this->assertSame(2, $member->fresh()->free_used);
            $this->postJson('/api/redeem', ['code'=>'V-LAMA'])->assertConflict();
        } finally {
            File::deleteDirectory($temp);
        }
    }
}
