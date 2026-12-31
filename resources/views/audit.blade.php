<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>AI Crawl Auditor</title><style>
*{box-sizing:border-box}
:root{color-scheme:dark;--line:#3b3b3b;--muted:#bbb;--blue:#3970ff}
body{margin:0;background:#080808;color:#ededed;font:14px/1.55 system-ui,sans-serif}
main{max-width:820px;margin:auto;padding:28px 18px}
h1,h2,h3,p{margin:0 0 12px}h2{font-size:18px}h3{font-size:15px}
section{background:#1b1b1b;border:1px solid var(--line);border-radius:16px;padding:18px;margin:16px 0}
form{display:flex;flex-wrap:wrap;align-items:center;gap:12px}
input[type=url]{flex:1;min-width:min(100%,230px);padding:11px;background:#111;color:inherit;border:1px solid var(--line);border-radius:8px}
button{background:#2858d8;color:white;border:0;padding:11px 16px;border-radius:8px;cursor:pointer;font-weight:600}
a{color:#9ab6ff}small,.muted{color:var(--muted)}p,pre,summary{overflow-wrap:anywhere}
.overview{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:12px 0 18px}
.scorebox{border:1px solid var(--line);border-radius:12px;display:grid;justify-items:center;align-content:center;gap:14px;padding:18px;text-align:center}
.ring{width:104px;aspect-ratio:1;border-radius:50%;display:grid;place-items:center;background:conic-gradient(var(--blue) calc(var(--score)*1%),#333 0);font-size:26px;font-weight:750}
.ring span{width:calc(100% - 16px);aspect-ratio:1;display:grid;place-items:center;background:#1b1b1b;border-radius:50%}
dl{margin:0}dl div{display:flex;justify-content:space-between;gap:12px;padding:5px 0}dd{margin:0;font-weight:700}
.results{border-top:1px solid var(--line);padding-top:16px}
details{border-bottom:1px solid #303030}summary{cursor:pointer;padding:10px 0}
summary:focus-visible,button:focus-visible,input:focus-visible{outline:2px solid #9ab6ff;outline-offset:3px}
.row{display:inline-flex;width:calc(100% - 20px);justify-content:space-between;gap:12px;vertical-align:top}
.status{text-align:right;flex-shrink:0}.pass{color:#50df98}.warn{color:#ff9b52}.fail{color:#ff8585}.unknown{color:#ccc}
.detail{padding:0 0 10px 20px;color:var(--muted)}pre{white-space:pre-wrap;background:#111;padding:14px;border-radius:8px;max-height:400px;overflow:auto}
.foot{margin-top:14px;color:var(--muted)}
@media(max-width:520px){.overview{grid-template-columns:1fr}section{padding:14px}}
.tabs{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
[hidden]{display:none!important}
.tabs button{background:#242424;border:1px solid var(--line)}
.tabs [aria-selected=true]{background:#2858d8;border-color:#7294ff}
</style></head><body><main>
<h1>AI Crawl Auditor</h1><p>Public URL accessibility, robots policy and initial HTML extraction.</p><section><form method="post" action="/audit" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Auditing…'">@csrf<input type="url" name="url" required aria-label="Public website URL" placeholder="https://example.com" value="{{ old('url',$report['url']??'') }}"><label><input type="checkbox" name="probe" value="1" checked> Simulate allowed crawlers</label><label><input type="checkbox" name="speed" value="1" @checked(old('speed', isset($report) && session('audit.speed', false)))> Mobile Speed Index (send URL to Google PageSpeed Insights)</label><button>Run audit</button></form>@foreach($errors->all() as $error)<p class="fail">{{ $error }}</p>@endforeach</section>
@isset($report)
@php
    $labels = ['pass' => 'Passed', 'warn' => 'Warning', 'fail' => 'Failed', 'unknown' => 'Not tested'];
    $icons = ['pass' => '✓', 'warn' => '⚠', 'fail' => '×', 'unknown' => '⊖'];
    $crawlerLabels = ['pass' => 'Allowed', 'warn' => 'Restricted', 'unknown' => 'Unknown'];
    $crawlerCounts = collect($report['bots'])->map(fn ($bot) => match ($bot['allow']) {
        true => 'pass', false => 'warn', default => 'unknown',
    })->countBy();
@endphp
<section>
    <h2>Audit overview</h2>
    <p class="muted">{{ $report['final'] }}</p>
    <p>{{ $report['data']['words'] }} extracted words · {{ $report['data']['links'] }} links · {{ count($report['data']['headings']) }} headings</p>
    <button id="export">Download JSON report</button>
</section>
<div class="tabs" role="tablist" aria-label="Audit results" hidden>
    @foreach(['technical' => 'Technical checklist and fixes', 'modern' => 'Modern Web Guidance readiness', 'crawler' => 'AI crawler matrix', 'metrics' => 'Speed & agentic search', 'content' => 'Extracted content', 'limits' => 'Limitations'] as $id => $label)
        <button type="button" role="tab" id="tab-{{ $id }}" aria-controls="panel-{{ $id }}">{{ $label }}</button>
    @endforeach
</div>
@foreach([
    ['Technical checklist and fixes', $report['checks'], $report['score'], 'Technical checklist score'],
    ['Modern Web Guidance readiness', $report['modern']['checks'], $report['modern']['score'], 'Evaluated checks score'],
] as [$title, $checks, $score, $caption])
    @php
        $modern = $title === 'Modern Web Guidance readiness';
        $counts = collect($checks)->countBy('status');
    @endphp
    <section role="tabpanel" id="panel-{{ $modern ? 'modern' : 'technical' }}" aria-labelledby="tab-{{ $modern ? 'modern' : 'technical' }}">
        <h2>{{ $title }}</h2>
        @if($modern)
            <p class="muted">Baseline target: {{ $report['modern']['baseline'] }}</p>
        @endif
        <div class="overview">
            <div class="scorebox">
                <div class="ring" style="--score: {{ (float) $score }}"><span>{{ $score === null ? '—' : $score.'%' }}</span></div>
                <strong>{{ $caption }}</strong>
            </div>
            <dl>
                <div><dt>Total checks</dt><dd>{{ count($checks) }}</dd></div>
                <div><dt>Passed</dt><dd class="pass">{{ $counts->get('pass', 0) }}</dd></div>
                <div><dt>Warnings</dt><dd class="warn">{{ $counts->get('warn', 0) }}</dd></div>
                <div><dt>Failed</dt><dd class="fail">{{ $counts->get('fail', 0) }}</dd></div>
                <div><dt>Not evaluated</dt><dd>{{ $counts->get('unknown', 0) }}</dd></div>
            </dl>
        </div>
        <div class="results">
            <h3>Audit results</h3>
            @foreach($checks as $check)
                <details>
                    <summary><span class="row">
                        <span><span aria-hidden="true" class="{{ $check['status'] }}">{{ $icons[$check['status']] }}</span> {{ $check['name'] }}</span>
                        <span class="status {{ $check['status'] }}">{{ $labels[$check['status']] }}</span>
                    </span></summary>
                    <div class="detail">
                        @if($modern)<p>{{ $check['category'] }}</p>@endif
                        <p>{{ $check['evidence'] }}</p>
                        @if(!empty($check['elements']))
                            <p>Matching tags from the fetched HTML. Formatting may differ from the source.</p>
                            @foreach($check['elements'] as $element)
                                <small>Response line {{ $element['line'] }}@if($element['truncated']) · Tag shortened @endif</small>
                                <pre><code>{{ $element['html'] }}</code></pre>
                            @endforeach
                            @if($check['element_count'] > count($check['elements']))
                                <p>Showing the first {{ count($check['elements']) }} of {{ $check['element_count'] }} matching tags.</p>
                            @endif
                        @endif
                        @if($modern || $check['status'] !== 'pass')<p>{{ $check['fix'] }}</p>@endif
                        @if($modern)<small>Official CLI: retrieve {{ $check['guide'] }}</small>@endif
                    </div>
                </details>
            @endforeach
        </div>
        @if($modern)
            <p class="foot">Score coverage: {{ $report['modern']['evaluated'] }} of {{ $report['modern']['total'] }} checks evaluated. Independent HTML assessment. <a href="{{ $report['modern']['reference'] }}" target="_blank" rel="noopener noreferrer">Official guidance</a></p>
        @else
            <p class="foot">The technical score summarizes checklist findings. It does not measure AI visibility.</p>
        @endif
    </section>
@endforeach
<section role="tabpanel" id="panel-crawler" aria-labelledby="tab-crawler">
    <h2>AI crawler matrix</h2>
    <p class="muted">HTTP tests simulate crawler requests locally. Only allowed agents are eligible for probes.</p>
    <dl class="overview">
        @foreach($crawlerLabels as $status => $label)
            <div><dt>{{ $label }}</dt><dd class="{{ $status }}">{{ $crawlerCounts->get($status, 0) }}</dd></div>
        @endforeach
    </dl>
    <div class="results">
        <h3>Crawler results</h3>
        @foreach($report['bots'] as $bot)
            @php($status = match ($bot['allow']) { true => 'pass', false => 'warn', default => 'unknown' })
            <details>
                <summary><span class="row">
                    <span><span aria-hidden="true" class="{{ $status }}">{{ $icons[$status] }}</span> {{ $bot['agent'] }}</span>
                    <span class="status {{ $status }}">{{ $crawlerLabels[$status] }}</span>
                </span></summary>
                <div class="detail">
                    <p>{{ $bot['purpose'] }}</p>
                    <p>HTTP {{ $bot['http'] ?? '—' }} · Words {{ $bot['words'] ?? '—' }} · Token overlap {{ $bot['coverage'] === null ? '—' : $bot['coverage'].'%' }}</p>
                    <p>{{ $bot['note'] }} {{ $bot['error'] ?? '' }}</p>
                    @if($bot['allow'] === false)
                        <p>Review intentional policy before changing robots.txt.</p>
                    @elseif($bot['http'] !== null && $bot['http'] !== 200)
                        <p>Inspect CDN/WAF and server logs.</p>
                    @endif
                </div>
            </details>
        @endforeach
    </div>
</section>
<section role="tabpanel" id="panel-metrics" aria-labelledby="tab-metrics">
    <h2>Speed &amp; agentic search</h2>
    <div class="overview">
        <div class="scorebox">
            <strong>{{ $report['speed']['milliseconds'] === null ? 'Not measured' : number_format($report['speed']['milliseconds'] / 1000, 2).' s' }}</strong>
            <span>Mobile Speed Index</span>
            <small>{{ $report['speed']['message'] }}</small>
        </div>
        <div class="scorebox">
            <div class="ring" style="--score: {{ (float) $report['agentic']['score'] }}"><span>{{ $report['agentic']['score'] === null ? '—' : $report['agentic']['score'].'%' }}</span></div>
            <strong>Agentic Search score</strong>
        </div>
    </div>
    <p class="muted">Readiness heuristic based on initial HTML and search crawler robots policies. {{ $report['agentic']['evaluated'] }} of {{ count($report['agentic']['signals']) }} signals evaluated. Passed signals earn 1 point, warnings earn half a point, and failures earn zero. Unknown signals are excluded.</p>
    <dl>
        @foreach($report['agentic']['signals'] as $name => $status)
            <div><dt>{{ $name }}</dt><dd class="{{ $status }}">{{ $labels[$status] }}</dd></div>
        @endforeach
    </dl>
</section>
<section role="tabpanel" id="panel-content" aria-labelledby="tab-content"><h2>Extracted content</h2><details><summary>Headings</summary>@foreach($report['data']['headings'] as $h)<p>{{ strtoupper($h['tag']) }} — {{ $h['text'] }}</p>@endforeach</details><details><summary>Raw HTML text extraction</summary><pre>{{ $report['data']['text'] }}</pre></details><details><summary>robots.txt</summary><pre>{{ $report['robots'] }}</pre></details><details><summary>Redirect chain</summary><pre>{{ json_encode($report['chain'],JSON_PRETTY_PRINT) }}</pre></details></section>
<section role="tabpanel" id="panel-limits" aria-labelledby="tab-limits"><h2>Limitations</h2>@foreach($report['limitations'] as $l)<p>{{ $l }}</p>@endforeach</section>
<script>
const tablist = document.querySelector('[role="tablist"]');
const tabs = [...tablist.querySelectorAll('[role="tab"]')];
function selectTab(active, focus = false) {
    for (const tab of tabs) {
        const selected = tab === active;
        tab.setAttribute('aria-selected', selected);
        tab.tabIndex = selected ? 0 : -1;
        const panel = document.getElementById(tab.getAttribute('aria-controls'));
        panel.hidden = !selected;
        panel.tabIndex = 0;
    }
    if (focus) active.focus();
}
tablist.addEventListener('click', event => {
    if (tabs.includes(event.target)) selectTab(event.target);
});
tablist.addEventListener('keydown', event => {
    const index = tabs.indexOf(event.target);
    const destinations = {ArrowRight: (index + 1) % tabs.length, ArrowLeft: (index + tabs.length - 1) % tabs.length, Home: 0, End: tabs.length - 1};
    if (!(event.key in destinations) || index < 0) return;
    event.preventDefault();
    selectTab(tabs[destinations[event.key]], true);
});
selectTab(tabs[0]);
tablist.hidden = false;
const report={{ Illuminate\Support\Js::from($report) }};document.getElementById('export').onclick=()=>{const u=URL.createObjectURL(new Blob([JSON.stringify(report,null,2)],{type:'application/json'}));const a=document.createElement('a');a.href=u;a.download='crawl-audit.json';a.click();URL.revokeObjectURL(u);};</script>
@endisset
</main></body></html>
