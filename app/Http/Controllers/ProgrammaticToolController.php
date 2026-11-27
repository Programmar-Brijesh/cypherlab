<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgrammaticToolController extends Controller
{
    /**
     * Display a specialized programmatic developer tool landing page.
     */
    public function show(Request $request, string $slug): View
    {
        $tool = config("programmatic_tools.{$slug}");

        if (!$tool) {
            abort(404, 'Developer utility not found.');
        }

        $canonicalUrl = route('tools.' . $slug);

        $breadcrumbs = [
            'Home' => route('home'),
            'Tools' => route('home'),
            $tool['parent_title'] => route($tool['parent_route']),
            $tool['name'] => $canonicalUrl,
        ];

        return view('tools.programmatic.show', [
            'tool' => $tool,
            'slug' => $slug,
            'canonicalUrl' => $canonicalUrl,
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
