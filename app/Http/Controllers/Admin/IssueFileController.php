<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Issue;
use App\Models\IssueFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IssueFileController extends Controller
{
    public function index(Issue $issue): View
    {
        return view('admin.issues.files.index', ['issue' => $issue, 'files' => $issue->files]);
    }

    public function store(Request $request, Issue $issue): RedirectResponse
    {
        $data = $this->validateFile($request);

        $data['issue_id'] = $issue->id;
        // Without a PDF the entry is a subheading in the contents list.
        $data['file_path'] = $request->hasFile('file') ? $request->file('file')->store('issues/files', 'public') : null;

        IssueFile::create($data);

        return redirect()->route('admin.issues.files.index', $issue)->with('status', 'issue-file-added');
    }

    public function edit(Issue $issue, IssueFile $file): View
    {
        abort_unless($file->issue_id === $issue->id, 404);

        return view('admin.issues.files.edit', ['issue' => $issue, 'file' => $file]);
    }

    public function update(Request $request, Issue $issue, IssueFile $file): RedirectResponse
    {
        abort_unless($file->issue_id === $issue->id, 404);

        $data = $this->validateFile($request);

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('issues/files', 'public');
        } elseif ($request->boolean('remove_file')) {
            // Dropping the PDF turns the entry into a subheading.
            $data['file_path'] = null;
        }

        $file->update($data);

        return redirect()->route('admin.issues.files.index', $issue)->with('status', 'issue-file-updated');
    }

    public function destroy(Issue $issue, IssueFile $file): RedirectResponse
    {
        abort_unless($file->issue_id === $issue->id, 404);

        $file->delete();

        return redirect()->route('admin.issues.files.index', $issue)->with('status', 'issue-file-deleted');
    }

    /**
     * Move an entry one place up or down in the contents list. The whole
     * list is renumbered 1..n, so duplicate sort_order values left by
     * manual entry never block a move.
     */
    public function move(Request $request, Issue $issue, IssueFile $file): RedirectResponse
    {
        abort_unless($file->issue_id === $issue->id, 404);

        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $ids = $issue->files()->pluck('id')->all();
        $index = array_search($file->id, $ids, true);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($target >= 0 && $target < count($ids)) {
            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
        }

        DB::transaction(function () use ($ids) {
            foreach ($ids as $position => $id) {
                IssueFile::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return redirect()->route('admin.issues.files.index', $issue);
    }

    private function validateFile(Request $request): array
    {
        $data = $request->validate([
            'label_ka' => ['required', 'string', 'max:255'],
            'label_en' => ['required', 'string', 'max:255'],
            'author_ka' => ['nullable', 'string', 'max:255'],
            'author_en' => ['nullable', 'string', 'max:255'],
            'pages' => ['nullable', 'string', 'max:50'],
            'abstract_ka' => ['nullable', 'string'],
            'abstract_en' => ['nullable', 'string'],
            'keywords_ka' => ['nullable', 'string', 'max:500'],
            'keywords_en' => ['nullable', 'string', 'max:500'],
            'doi' => ['nullable', 'string', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $data['sort_order'] = $data['sort_order'] ?? 0;
        unset($data['file']);

        return $data;
    }
}
