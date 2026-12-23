<?php
namespace App\Http\Controllers;
use App\Services\Audit;
use Illuminate\Http\Request;
class AuditController extends Controller {
 public function index(){return view('audit');}
 public function show(Request $request)
 {
     $report = $request->session()->get('audit.report');
     return $report === null ? redirect('/') : view('audit', compact('report'));
 }

 public function run(Request $request, Audit $audit)
 {
     $validated = $request->validate([
         'url' => 'required|url:http,https|max:2048',
         'probe' => 'nullable|boolean',
         'speed' => 'nullable|boolean',
     ]);
     try {
         $report = $audit->run($validated['url'], $request->boolean('probe'), $request->boolean('speed'));
     } catch (\Throwable $e) {
         return redirect('/')->withInput()->withErrors(['url' => $e->getMessage()]);
     }
     $request->session()->put('audit.report', $report);
     $request->session()->put('audit.speed', $request->boolean('speed'));
     return redirect()->route('audit.show', [], 303);
 }
}
