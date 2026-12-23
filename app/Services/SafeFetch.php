<?php
namespace App\Services;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use RuntimeException;
class SafeFetch {
    public function get(string $url, string $agent='LocalCrawlAudit/1.0'): array {
        $chain=[];
        for($hop=0;$hop<5;$hop++) {
            $p=parse_url($url); $host=$p['host']??''; $scheme=$p['scheme']??'';
            if(!in_array($scheme,['http','https'],true)||!preg_match('/^[a-zA-Z0-9.-]+$/D',$host)||isset($p['user'])||isset($p['pass'])||isset($p['port'])&&$p['port']!==($scheme==='https'?443:80)) throw new RuntimeException('Only public HTTP(S) hostnames on standard ports are supported.');
            $ips=gethostbynamel($host); if(!$ips) throw new RuntimeException('DNS lookup failed (IPv4 required).');
            foreach($ips as $ip) if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_GLOBAL_RANGE)) throw new RuntimeException('Non-public network address blocked.');
            $headers=[];$body='';$overflow=false;$ch=curl_init($url);$start=microtime(true);
            curl_setopt_array($ch,[CURLOPT_USERAGENT=>$agent,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>10,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_PROXY=>'',CURLOPT_RESOLVE=>[$host.':'.($scheme==='https'?443:80).':'.$ips[0]],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_ENCODING=>'',CURLOPT_HEADERFUNCTION=>function($ch,$line)use(&$headers){if(str_starts_with($line,'HTTP/'))$headers=[];elseif(str_contains($line,':')){[$k,$v]=explode(':',$line,2);$headers[strtolower(trim($k))][]=trim($v);}return strlen($line);},CURLOPT_WRITEFUNCTION=>function($ch,$chunk)use(&$body,&$overflow){if(strlen($body)+strlen($chunk)>3000000){$overflow=true;return 0;}$body.=$chunk;return strlen($chunk);}]);
            $ok=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$error=curl_error($ch);curl_close($ch);
            if($ok===false&&!$overflow)throw new RuntimeException($error?:'Request failed');
            $chain[]=['url'=>$url,'status'=>$status];
            if(in_array($status,[301,302,303,307,308])&&isset($headers['location'][0])){$url=(string)UriResolver::resolve(new Uri($url),new Uri($headers['location'][0]));continue;}
            return compact('url','status','headers','body','chain','overflow')+['ms'=>round((microtime(true)-$start)*1000)];
        } throw new RuntimeException('Too many redirects');
    }
}
