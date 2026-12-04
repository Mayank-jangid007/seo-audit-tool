<?php

namespace App\Http\Controllers;

use App\Services\SeoAuditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class AuditController extends Controller
{
    public function form(): View
    {
        return view('audit.form');
    }

    public function run(Request $request, SeoAuditor $auditor): View|RedirectResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        try {
            $report = $auditor->audit($validated['url']);
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['url' => 'Could not fetch that page. Please check the URL and try again.']);
        }

        return view('audit.report', ['report' => $report]);
    }
}
