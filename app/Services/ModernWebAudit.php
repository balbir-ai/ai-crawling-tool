<?php
namespace App\Services;
use DOMDocument;
use DOMXPath;

/** Independent initial-HTML heuristics inspired by Chrome guidance, not Google certification. */
class ModernWebAudit {
    public function run(string $html, bool $complete=true): array {
        $d=new DOMDocument(); @$d->loadHTML('<?xml encoding="UTF-8">'.($html?:'<html></html>'),LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING); $x=new DOMXPath($d);
        $count=fn($s)=>$x->query($s)->length;
        $checks=[];
        $add=function($category,$name,$status,$evidence,$fix,$guide)use(&$checks,$complete){if(!$complete && $status!=='unknown'){$status='unknown';$evidence='Initial HTML unavailable or incomplete; observation: '.$evidence;} $checks[]=compact('category','name','status','evidence','fix','guide');};
        $check=function($category,$name,$bad,$evidence,$fix,$guide)use($add){$add($category,$name,$bad?'warn':'pass',$evidence,$fix,$guide);};
        $check('HTML','HTML5 doctype',!preg_match('/^\s*(?:\xEF\xBB\xBF)?\s*<!doctype\s+html\s*>/i',$html),'HTML5 doctype presence','Use <!doctype html> to avoid quirks mode.','html');
        $check('HTML','Document language',!$count('//html[@lang and normalize-space(@lang)!=""]'),'Non-empty html lang attribute','Set lang to the actual document language.','accessibility');
        $check('Responsive','Viewport declaration',!$count('//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="viewport" and contains(@content,"width=device-width")]'),'Viewport width=device-width presence','Set a responsive viewport without disabling zoom.','html');
        $check('HTML','Main landmark',$count('//main|//*[@role="main"]')!==1,$count('//main|//*[@role="main"]').' main landmarks in source','Provide one primary visible main landmark; verify hidden alternative layouts.','accessibility');
        $n=$count('//img[not(@alt)]');$check('Accessibility','Image alternatives',$n>0,"$n images missing alt",'Use meaningful alt text or empty alt for decorative images.','accessibility');
        $n=$count('//a[not(@href) and not(@id) and not(@name)]');$check('HTML','Anchor semantics',$n>0,"$n anchors without href/id/name",'Use anchors with href for navigation and buttons for actions. Review placeholders.','html');
        $n=$count('//*[@onclick and (self::div or self::span) and not(@role)]');$check('Accessibility','Clickable generic elements',$n>0,"$n div/span elements with inline click handlers and no role",'Prefer native buttons or links; check keyboard operation and accessible names.','accessibility');
        $n=$count('//button[not(@aria-label) and not(@aria-labelledby) and not(normalize-space(.)) and not(.//img[@alt and normalize-space(@alt)!=""])]');$check('Accessibility','Button naming heuristic',$n>0,"$n buttons without obvious text or naming attributes",'Provide a meaningful accessible name; verify computed names in browser.','accessibility');
        $ids=[];foreach($x->query('//*[@id]') as $node){$id=$node->getAttribute('id');if($id!=='')$ids[$id]=($ids[$id]??0)+1;} $duplicates=array_keys(array_filter($ids,fn($v)=>$v>1));$check('HTML','Duplicate IDs',count($duplicates)>0,count($duplicates).' duplicated IDs: '.implode(', ',array_slice($duplicates,0,10)),'Use unique IDs and update associated labels and ARIA references.','html');
        $n=$count('//head/script[@src and not(@async) and not(@defer) and not(@type="module") and (not(@type) or @type="text/javascript" or @type="application/javascript")]');$check('Performance','Potential parser-blocking scripts',$n>0,"$n external classic head scripts without async/defer",'Review execution dependencies; defer noncritical scripts or use modules when appropriate.','html');
        $n=$count('//img[not(@width) or not(@height)]');$check('Performance','Image size attributes',$n>0,"$n images lack explicit width or height attributes",'Reserve image space using dimensions or CSS aspect-ratio; verify actual layout shift.','html');
        $n=$count('//img[@loading="lazy" and @fetchpriority="high"]');$check('Performance','Conflicting image loading hints',$n>0,"$n lazy images also marked high priority",'Avoid lazy loading the actual LCP image; prioritize only critical resources.','html');
        foreach([
            ['Compatibility','Baseline feature compatibility','Inspect all delivered CSS/JS and project browser targets; map features to current Baseline data.','html'],
            ['CSS','Responsive layout and modern CSS','Test layouts at multiple widths; assess container queries and grid only where useful.','html'],
            ['CSS','Reduced motion','Inspect animation styles and test prefers-reduced-motion in a browser.','accessibility'],
            ['Accessibility','Keyboard, focus and contrast','Use browser accessibility checks and manual keyboard/focus testing.','accessibility'],
            ['Forms','Form labels and validation','Inspect computed accessible names, error announcements and native validation behavior.','accessibility'],
            ['Performance','LCP, INP and CLS','Measure lab performance and use field data where available; INP requires interactions or field data.','html'],
            ['JavaScript','Progressive enhancement','Compare JavaScript-disabled and enabled browser behavior; verify essential interactions.','html'],
            ['UI','Native dialogs and popovers','Inspect applicable UI patterns, focus handling and feature fallbacks.','accessibility'],
            ['Compatibility','Cross-browser and fallback testing','Run Chromium, Firefox and WebKit tests against the chosen Baseline target.','html'],
            ['Source review','Modernization opportunities','Inspect original templates, CSS and JS using official Modern Web Guidance coding-agent skills.','html'],
        ] as [$category,$name,$fix,$guide]) $add($category,$name,'unknown','This audit reads initial HTML. The browser, interaction, or source checks below are required to evaluate this item.',$fix,$guide);
        $evaluated=array_filter($checks,fn($c)=>$c['status']!=='unknown');$passed=count(array_filter($evaluated,fn($c)=>$c['status']==='pass'));
        return ['score'=>count($evaluated)?round(100*$passed/count($evaluated)):null,'evaluated'=>count($evaluated),'total'=>count($checks),'checks'=>$checks,'baseline'=>'Widely available (review target; not verified)','reference'=>'https://developer.chrome.com/docs/modern-web-guidance/get-started'];
    }
}
