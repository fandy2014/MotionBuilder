<?php
namespace App\Services;

use App\Models\Video;
use Illuminate\Support\Facades\Validator;

final class TemplatePlan
{
    public static function clean(array $input, int $images): array
    {
        $rules = ['title'=>'nullable|string|max:120','cover_title'=>'nullable|string|max:60','scenes'=>'required|array|list|min:1|max:16','scenes.*'=>'required|array'];
        foreach (['caption_title'=>60,'caption_sub'=>90,'narration'=>600,'visual'=>1500] as $key=>$limit) {
            $rules["scenes.*.$key"] = "nullable|string|max:$limit";
        }
        $rules['scenes.*.image'] = "nullable|integer|min:0|max:$images";
        Validator::make($input,$rules)->validate();
        $scenes = [];
        foreach ($input['scenes'] as $i=>$s) {
            $scenes[] = ['src'=>$i,'narration'=>trim($s['narration'] ?? ''),'caption_title'=>$s['caption_title'] ?? '',
                'caption_sub'=>$s['caption_sub'] ?? '', 'visual'=>$s['visual'] ?? '', 'image'=>(int)($s['image'] ?? 0)];
        }
        abort_unless(array_filter(array_column($scenes,'narration'),'strlen'),422,'Isi narasi minimal satu adegan.');
        return ['title'=>$input['title'] ?? 'Video','cover_title'=>$input['cover_title'] ?? '', 'scenes'=>$scenes];
    }

    private static function draft(string $prompt, array $options): array
    {
        $script = trim(preg_replace('/\s+/u',' ',$prompt));
        $target = ['pendek'=>2,'sedang'=>4,'panjang'=>8][$options['length'] ?? 'sedang'] ?? 4;
        $budget = max(80,min(600,(int)ceil(mb_strlen($script)/$target)));
        $chunks = []; $line = '';
        foreach (preg_split('/(?<=[.!?])\s+/u',$script) as $sentence) {
            foreach (explode(' ',$sentence) as $word) {
                if ($line !== '' && mb_strlen($line.' '.$word)>$budget) { $chunks[]=$line; $line=''; }
                while (mb_strlen($word)>600) { $chunks[]=mb_substr($word,0,600); $word=mb_substr($word,600); }
                $line=trim($line.' '.$word);
            }
            if (mb_strlen($line)>=$budget/2) { $chunks[]=$line; $line=''; }
        }
        if ($line!=='') $chunks[]=$line;
        // Pathological sentence breaks can exceed the scene cap; regroup without dropping script text.
        if (count($chunks)>16) $chunks=mb_str_split($script,600);
        $title = mb_substr($script,0,60); $scenes=[];
        foreach ($chunks as $i=>$text) {
            $scenes[] = ['caption_title'=>mb_substr($text,0,60),'caption_sub'=>'','narration'=>mb_substr($text,0,600),
                'image'=>isset($options['images'][$i]) ? $i+1 : 0];
        }
        return ['title'=>$title,'cover_title'=>$title,'scenes'=>$scenes];
    }

    public static function run(Video $video,array $job, ?array $edit): array
    {
        $o = $job['options'];
        $plan = self::clean($edit ?? self::draft($job['prompt'],$o),count($o['images'] ?? []));
        if ($edit === null && isset($job['series'])) {
            $plan['title'] = $job['name'];
            $plan['cover_title'] = mb_substr($job['name'], 0, 60);
        }
        $job['plan']=$plan; $job['title']=$plan['title']; $job['pipeline']='fixed-template';
        if ($edit === null && ($o['review'] ?? false)) {
            return array_merge($job,['phase'=>'plan','status'=>'review','stage'=>'Periksa naskah']);
        }
        $project = ['name'=>$plan['title'],'ratio'=>$o['ratio'] ?? '16:9','accent'=>$o['accent'] ?? '#ffd34d',
            'watermark'=>$o['watermark'] ?? '', 'musicOn'=>!empty($o['music']), 'whooshOn'=>false,'scenes'=>[]];
        foreach ($plan['scenes'] as $s) {
            $image=$o['images'][$s['image']-1]['url'] ?? '';
            $project['scenes'][]=['type'=>$image ? 'gambar':'judul','image'=>$image,'title'=>$s['caption_title'],
                'subtitle'=>($o['subtitles'] ?? true) ? ($s['caption_sub'] ?: mb_substr($s['narration'],0,90)) : '',
                'spokenText'=>$s['narration']];
        }
        $job['phase']='build';
        $result=IsolatedRender::run($video,array_merge($job,['project'=>$project]));
        unset($result['project']);
        return $result;
    }
}
