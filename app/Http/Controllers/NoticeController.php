<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NoticeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $search = trim((string) $request->query('q'));

        $notices = Notice::with('author')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$search}%")
                ->orWhere('content', 'like', "%{$search}%")))
            ->when(isset(Notice::CATEGORIES[(string) $request->query('category')]), fn ($q) => $q->where('category', $request->query('category')))
            ->when(isset(Notice::PRIORITIES[(string) $request->query('priority')]), fn ($q) => $q->where('priority', $request->query('priority')))
            ->orderByDesc('is_pinned')
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('notices.index', [
            'notices' => $notices,
            'search' => $search,
            'filters' => $request->only('category', 'priority'),
            'canPublish' => $user->isTeam() || $user->isSuperAdmin(),
            'canDelete' => $user->isManager() || $user->isSuperAdmin(),
        ]);
    }

    public function store(Request $request, ActivityLogger $activity)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(array_keys(Notice::CATEGORIES))],
            'priority' => ['required', Rule::in(array_keys(Notice::PRIORITIES))],
            'content' => ['required', 'string', 'max:5000'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $notice = Notice::create([
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'category' => $data['category'],
            'priority' => $data['priority'],
            'content' => $data['content'],
            'is_pinned' => $request->boolean('is_pinned'),
            'published_at' => now(),
        ]);

        $activity->log('notice.published', 'Notice "'.$notice->title.'" was published.', null, ['notice_id' => $notice->id]);

        return redirect()->route('notices.index')->with('status', 'Notice published.');
    }

    public function destroy(Notice $notice, ActivityLogger $activity)
    {
        $title = $notice->title;
        $notice->delete();

        $activity->log('notice.deleted', 'Notice "'.$title.'" was removed.');

        return back()->with('status', 'Notice removed.');
    }
}
