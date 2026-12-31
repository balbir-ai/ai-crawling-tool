<?php
namespace App\Services;
use DOMDocument;use DOMXPath;use Throwable;
class Audit {
    public function __construct(private SafeFetch $fetch){}
    public const BOTS=['OAI-SearchBot'=>'ChatGPT search','ChatGPT-User'=>'ChatGPT user fetch','GPTBot'=>'OpenAI training','Googlebot'=>'Google search / Gemini proxy','Google-Extended'=>'Gemini policy token','Claude-SearchBot'=>'Claude search','Claude-User'=>'Claude user fetch','ClaudeBot'=>'Anthropic training','PerplexityBot'=>'Perplexity search','Perplexity-User'=>'Perplexity user fetch','bingbot'=>'Bing / Copilot proxy','Meta-ExternalAgent'=>'Meta automated','Meta-ExternalFetcher'=>'Meta user fetch','Applebot'=>'Apple search','CCBot'=>'Common Crawl'];
    private function attempt($url,$agent='LocalCrawlAudit/1.0'){try{return $this->fetch->get($url,$agent);}catch(Throwable $e){return ['error'=>$e->getMessage()];}}
    private function parse($html){$d=new DOMDocument();@$d->loadHTML('<?xml encoding="UTF-8">'.($html?:'<html></html>'),LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);return new DOMXPath($d);}
    private function words($s){preg_match_all('/[\p{L}\p{N}]+/u',$s,$m);return count($m[0]);}
    private function extract($html){$x=$this->parse($html);$q=fn($s)=>$x->query($s);$headings=[];foreach($q('//h1|//h2|//h3|//h4|//h5|//h6') as $n)$headings[]=['tag'=>$n->nodeName,'text'=>trim($n->textContent)];$text=[];foreach($q('//body//text()[not(ancestor::script or ancestor::style or ancestor::noscript or ancestor::template or ancestor::svg)]') as $n){$v=trim($n->nodeValue);if($v!=='')$text[]=$v;} $t=implode("\n",$text);$meta=[];foreach($q('//meta[@name]') as $n)$meta[strtolower($n->getAttribute('name'))][]=$n->getAttribute('content');$schema=0;$invalid=0;foreach($q('//script[@type="application/ld+json"]') as $n){$schema++;json_decode($n->textContent);if(json_last_error()!==JSON_ERROR_NONE)$invalid++;}return ['text'=>$t,'words'=>$this->words($t),'title'=>trim($q('//title')->item(0)?->textContent??''),'meta'=>$meta,'canonical'=>$q('//link[contains(concat(" ",normalize-space(@rel)," ")," canonical ")]')->item(0)?->getAttribute('href')??'','headings'=>$headings,'h1'=>$q('//h1')->length,'links'=>$q('//a[@href]')->length,'images'=>$q('//img')->length,'missing_alt'=>$q('//img[not(@alt)]')->length,'schema'=>$schema,'invalid_schema'=>$invalid,'lang'=>$q('//html')->item(0)?->getAttribute('lang')??''];}
    public function run(string $url,bool $probe=true, bool $measureSpeed=false):array{
        set_time_limit(240);$base=$this->fetch->get($url);$final=$base['url'];$p=parse_url($final);$origin=$p['scheme'].'://'.$p['host'];$path=($p['path']??'/').(isset($p['query'])?'?'.$p['query']:'');$robot=$this->attempt($origin.'/robots.txt');$rs=$robot['status']??0;$known=($rs>=200&&$rs<300&&!($robot['overflow']??false))||in_array($rs,[404,410],true);$rb=$rs>=200&&$rs<300?($robot['body']??''):'';$data=$this->extract($base['body']);$checks=[];
        $add=function($name,$status,$evidence,$fix,$severity='medium')use(&$checks){$checks[]=compact('name','status','evidence','fix','severity');};
        $add('HTTP response',$base['status']===200?'pass':'fail',(string)$base['status'],'Return HTTP 200 for public landing pages; inspect redirects, authentication and CDN rules.','high');
        $add('HTML response',str_contains(strtolower(implode(' ', $base['headers']['content-type']??[])),'text/html')?'pass':'warn',implode(' ', $base['headers']['content-type']??[]),'Serve a valid text/html response.');
        $add('Response size',$base['overflow']?'warn':'pass',strlen($base['body']).' bytes','Reduce excessive HTML; this tool caps downloads at 3 MB.');
        $add('HTTPS',$p['scheme']==='https'?'pass':'warn',$final,'Enable HTTPS and redirect HTTP to HTTPS.');
        $add('Redirects',count($base['chain'])<=1?'pass':'warn',count($base['chain'])-1 . ' redirect(s)','Link directly to the final canonical URL.');
        $add('robots.txt',$known?'pass':'unknown','HTTP '.$rs,'Ensure robots.txt is accessible and valid; review any 429 or 5xx responses.','high');
        $directives=implode(' ',array_merge($data['meta']['robots']??[],$base['headers']['x-robots-tag']??[]));$add('Indexing directives',preg_match('/\b(noindex|none)\b/i',$directives)?'fail':'pass',$directives?:'No generic noindex detected','Remove unintended noindex from meta robots or X-Robots-Tag; retain deliberate exclusions.','high');
        $add('Title',$data['title']!==''?'pass':'warn',$data['title']?:'Missing','Provide a descriptive unique title.');
        $add('Meta description',!empty($data['meta']['description'][0])?'pass':'warn',$data['meta']['description'][0]??'Missing','Add a concise page-specific description.');
        $add('Canonical',$data['canonical']===$final?'pass':'warn',$data['canonical']?:'Missing','Inspect the canonical target; use the preferred absolute URL. Different canonical targets may be intentional.');
        $add('H1 hierarchy',$data['h1']===1?'pass':'warn',$data['h1'].' H1 elements','Use a clear main heading and logical H2/H3 sections.');
        $add('HTML text availability',$data['words']>=100?'pass':'warn',$data['words'].' words (includes navigation; heuristic)','Ensure primary content appears in initial HTML. Compare with a real browser rendering.','high');
        $add('HTML links',$data['links']?'pass':'warn',$data['links'].' anchors','Use crawlable anchor tags with real href URLs.');
        $add('Image alt attributes',$data['missing_alt']?'warn':'pass',$data['missing_alt'].' missing of '.$data['images'],'Add descriptive alt for informative images and empty alt for decorative images.');
        $add('Structured data',$data['invalid_schema']?'warn':($data['schema']?'pass':'warn'),$data['schema'].' JSON-LD scripts; '.$data['invalid_schema'].' invalid JSON','Fix invalid JSON-LD; add only relevant schema. Syntax is not schema eligibility validation.');
        $add('Document language',$data['lang']?'pass':'warn',$data['lang']?:'Missing','Set the html lang attribute.');
        $add('Rendered completeness','unknown','Browser rendering not run','Compare browser-visible text, tabs and accordions with raw HTML.');
        $bots=[];foreach(self::BOTS as $agent=>$purpose){$allow=$known?Robots::allowed($rb,$agent,$path):null;$r=[];$words=null;$coverage=null;if($probe&&$allow===true&&$agent!=='Google-Extended'){$r=$this->attempt($final,$agent);if(isset($r['body'])&&$r['status']===200){$a=$this->extract($r['body']);$words=$a['words'];$baseTokens=array_unique(preg_split('/\s+/u',mb_strtolower($data['text']),-1,PREG_SPLIT_NO_EMPTY));$botTokens=array_unique(preg_split('/\s+/u',mb_strtolower($a['text']),-1,PREG_SPLIT_NO_EMPTY));$coverage=count($baseTokens)?round(100*count(array_intersect($baseTokens,$botTokens))/count($baseTokens)):null;}}$bots[]=compact('agent','purpose','allow','words','coverage')+['http'=>$r['status']??null,'error'=>$r['error']??null,'note'=>$agent==='Google-Extended'?'Policy only':($allow===false?'Probe skipped: robots restriction':($allow===null?'Probe skipped: unknown robots policy':'Local simulation; not provider verified'))];}
        $bots[]=['agent'=>'Grok','purpose'=>'Provider access','allow'=>null,'http'=>null,'words'=>null,'coverage'=>null,'error'=>null,'note'=>'No verified dedicated crawler profile configured. Test through actual platform.'];
        $scored=array_filter($checks,fn($c)=>$c['status']!=='unknown');$score=count($scored)?round(100*array_sum(array_map(fn($c)=>match($c['status']){'pass'=>1,'warn'=>0.5,default=>0},$scored))/count($scored)):null;
         $modern=(new ModernWebAudit())->run($base['body'], $base['status']===200 && !$base['overflow'] && str_contains(strtolower(implode(' ', $base['headers']['content-type']??[])), 'text/html'));
        $signals = collect($checks)->whereIn('name', ['HTTP response', 'HTML response', 'Indexing directives', 'Title', 'Canonical', 'H1 hierarchy', 'HTML text availability', 'Structured data'])->pluck('status', 'name')->all();
        foreach ($bots as $bot) {
            if (in_array($bot['agent'], ['OAI-SearchBot', 'Claude-SearchBot', 'PerplexityBot', 'Googlebot', 'bingbot'], true)) {
                $signals[$bot['agent'].' robots policy'] = match ($bot['allow']) {
                    true => 'pass', false => 'fail', default => 'unknown',
                };
            }
        }
        $evaluated = array_filter($signals, fn ($status) => $status !== 'unknown');
        $agentic = [
            'score' => $evaluated ? round(100 * array_sum(array_map(fn ($status) => match ($status) {
                'pass' => 1, 'warn' => 0.5, default => 0,
            }, $evaluated)) / count($evaluated)) : null,
            'evaluated' => count($evaluated),
            'signals' => $signals,
        ];
        $speed = ['milliseconds' => null, 'message' => 'Enable mobile Speed Index to request a Lighthouse measurement from Google PageSpeed Insights.'];
        if ($measureSpeed) {
            $speed['message'] = 'PageSpeed Insights returned no measurement. It may be unavailable, rate-limited, or unable to render this URL.';
            try {
                $parameters = ['url' => $final, 'strategy' => 'mobile'];
                if ($key = config('pagespeed.key')) {
                    $parameters['key'] = $key;
                }
                $result = \Illuminate\Support\Facades\Http::connectTimeout(5)->timeout(25)->withoutRedirecting()->get(
                    'https://www.googleapis.com/pagespeedonline/v5/runPagespeed',
                    $parameters
                );
                $value = $result->successful() ? $result->json('lighthouseResult.audits.speed-index.numericValue') : null;
                if (!$result->successful()) {
                    $speed['message'] = $result->status() === 429
                        ? 'PageSpeed Insights rate limit reached. Retry later or configure a PageSpeed API key.'
                        : 'PageSpeed Insights returned HTTP '.$result->status().'.';
                }
                if (is_numeric($value) && $value >= 0) {
                    $speed = ['milliseconds' => (float) $value, 'message' => 'Mobile Lighthouse lab measurement via Google PageSpeed Insights.'];
                }
            } catch (\Illuminate\Http\Client\ConnectionException) {
                $speed['message'] = 'Could not reach PageSpeed Insights within the time limit.';
            }
        }
        $html = $this->parse($base['body']);
        $this->addElementEvidence($checks, $html, [
            'Image alt attributes' => '//img[not(@alt)]',
        ]);
        $this->addElementEvidence($modern['checks'], $html, [
            'Image alternatives' => '//img[not(@alt)]',
            'Image size attributes' => '//img[not(@width) or not(@height)]',
        ]);

        return compact('url','final','data','checks','bots','score','modern','agentic','speed')+[
            'robots' => $rb,
            'chain' => $base['chain'],
            'limitations' => [
                'Live checks fetch the submitted page and its robots.txt. Use the Technical checklist to review response status, indexing directives and affected HTML.',
                'Crawler probes send real HTTP requests from this server using crawler user-agent strings. The crawler matrix reports the observed responses and the parsed robots policy.',
                'To confirm an actual crawler visit, check the site’s server logs and verify the caller using the provider’s published verification method. Use provider tools to verify indexing or citations where available.',
                'Content checks use the initial HTML response. Browser-rendered content, sitemap membership and authenticated pages require separate verification.',
            ],
        ];
    }

    private function addElementEvidence(array &$checks, DOMXPath $html, array $selectors): void
    {
        foreach ($checks as &$check) {
            $selector = $selectors[$check['name']] ?? null;
            if ($selector === null) {
                continue;
            }
            $elements = $html->query($selector);
            $check['element_count'] = $elements->length;
            $check['elements'] = [];
            foreach ($elements as $index => $element) {
                if ($index >= 50) {
                    break;
                }
                $markup = $element->ownerDocument->saveHTML($element);
                $check['elements'][] = [
                    'line' => $element->getLineNo(),
                    'html' => mb_strimwidth($markup, 0, 4000, '…', 'UTF-8'),
                    'truncated' => mb_strwidth($markup, 'UTF-8') > 4000,
                ];
            }
        }
        unset($check);
    }
}
