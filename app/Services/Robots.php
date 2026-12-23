<?php
namespace App\Services;
class Robots {
    public static function allowed(string $body,string $agent,string $path): bool {
        $groups=[];$agents=[];$rules=[];$seen=false;
        foreach(preg_split('/\R/',$body) as $line){$line=trim(explode('#',$line,2)[0]);if(!str_contains($line,':'))continue;[$key,$val]=array_map('trim',explode(':',$line,2));$key=strtolower($key);
            if($key==='user-agent'){if($seen){$groups[]=[$agents,$rules];$agents=[];$rules=[];$seen=false;}$agents[]=strtolower($val);}
            elseif(in_array($key,['allow','disallow'])&&$agents){$seen=true;if($val!=='')$rules[]=[$key,$val];}}
        if($agents)$groups[]=[$agents,$rules];$best=-1;$selected=[];$agent=strtolower($agent);
        foreach($groups as [$names,$rs]){ $score=-1;foreach($names as $name){if($name==='*')$score=max($score,0);elseif($name===$agent)$score=max($score,strlen($name));}if($score<0)continue;if($score>$best){$best=$score;$selected=$rs;}elseif($score===$best)$selected=array_merge($selected,$rs);}
        $len=-1;$allow=true;foreach($selected as [$key,$rule]){$end=str_ends_with($rule,'$');$pattern=$end?substr($rule,0,-1):$rule;$regex='~^'.str_replace('\\*','.*',preg_quote($pattern,'~')).($end?'$':'').'~';if(preg_match($regex,$path)){$n=strlen($pattern);if($n>$len||($n===$len&&$key==='allow')){$len=$n;$allow=$key==='allow';}}}return $allow;
    }
}
