<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use App\Models\IssueFile;
use App\Models\Setting;
use Illuminate\View\View;

class IssueController extends Controller
{
    public function current(string $locale): View
    {
        $issue = Issue::with('files')->where('is_current', true)->firstOrFail();

        return view('issues.show', ['issue' => $issue]);
    }

    public function archive(string $locale): View
    {
        $issues = Issue::orderByDesc('year')->orderByDesc('number')->get();

        return view('issues.archive', ['issues' => $issues]);
    }

    public function show(string $locale, Issue $issue): View
    {
        $issue->load('files');

        return view('issues.show', ['issue' => $issue]);
    }

    public function article(string $locale, Issue $issue, IssueFile $file): View
    {
        // Subheadings (entries without a PDF) have no page of their own.
        abort_unless($file->issue_id === $issue->id && $file->file_path, 404);

        return view('issues.article', [
            'issue' => $issue,
            'file' => $file,
            'journalName' => Setting::query()->first()?->site_name ?? config('app.name'),
        ]);
    }
}
