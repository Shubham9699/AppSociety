@extends('layouts.app')
@section('title', 'Notices')

@section('content')
    <div class="page-head">
        <div>
            <h1>Notice board</h1>
            <p>Announcements from your society team. Pinned notices stay on top.</p>
        </div>
        @if ($canPublish)
            <div class="actions"><button type="button" class="btn" data-modal-open="notice-modal">Publish a notice</button></div>
        @endif
    </div>

    <form method="GET" action="{{ route('notices.index') }}" class="filters" role="search">
        <div class="field">
            <label for="notice-search">Search</label>
            <input id="notice-search" type="search" name="q" value="{{ $search }}" placeholder="Title or content">
        </div>
        <div class="field">
            <label for="notice-category">Category</label>
            <select id="notice-category" name="category">
                <option value="">All categories</option>
                @foreach (\App\Models\Notice::CATEGORIES as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="notice-priority">Priority</label>
            <select id="notice-priority" name="priority">
                <option value="">All priorities</option>
                @foreach (\App\Models\Notice::PRIORITIES as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['priority'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn">Filter</button>
        <a class="btn btn-ghost" href="{{ route('notices.index') }}">Clear</a>
    </form>

    @forelse ($notices as $notice)
        <article class="item">
            <div class="item-head">
                <h2>{{ $notice->title }}</h2>
                <div class="actions">
                    @if ($notice->is_pinned)<span class="badge badge-pin">Pinned</span>@endif
                    <span class="badge badge-{{ $notice->priority }}">{{ \App\Models\Notice::PRIORITIES[$notice->priority] ?? $notice->priority }}</span>
                    @if ($canDelete)
                        <form method="POST" action="{{ route('notices.destroy', $notice) }}" class="inline-form" data-confirm="Remove this notice?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-ghost btn-sm">Remove</button>
                        </form>
                    @endif
                </div>
            </div>
            <div class="item-meta">
                <span>{{ \App\Models\Notice::CATEGORIES[$notice->category] ?? $notice->category }}</span>
                <span>{{ $notice->published_at?->format('d M Y, h:i A') }}</span>
                @if ($notice->author)<span>by {{ $notice->author->name }} ({{ $notice->author->roleLabel() }})</span>@endif
            </div>
            <div class="prewrap">{{ $notice->content }}</div>
        </article>
    @empty
        <div class="card"><p class="empty">No notices match.</p></div>
    @endforelse

    {{ $notices->links('partials.pagination') }}
@endsection

@push('modals')
    @if ($canPublish)
        <div class="modal" id="notice-modal" aria-hidden="true">
            <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="notice-modal-title">
                <div class="modal-head">
                    <h2 id="notice-modal-title">Publish a notice</h2>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
                </div>
                <form method="POST" action="{{ route('notices.store') }}">
                    @csrf
                    <input type="hidden" name="_modal" value="notice-modal">
                    <div class="modal-body">
                        <x-field scope="notice-modal" name="title" label="Title" required maxlength="160" />
                        <div class="form-row">
                            <x-select scope="notice-modal" name="category" label="Category" required :options="\App\Models\Notice::CATEGORIES" value="general" />
                            <x-select scope="notice-modal" name="priority" label="Priority" required :options="\App\Models\Notice::PRIORITIES" value="normal" />
                        </div>
                        <x-field scope="notice-modal" name="content" label="Content" type="textarea" required maxlength="5000" />
                        <div class="field">
                            <label class="check"><input type="checkbox" name="is_pinned" value="1" @checked(old('_modal') === 'notice-modal' && old('is_pinned'))> Pin to the top of the notice board</label>
                        </div>
                    </div>
                    <div class="modal-foot">
                        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
                        <button type="submit" class="btn">Publish</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endpush
