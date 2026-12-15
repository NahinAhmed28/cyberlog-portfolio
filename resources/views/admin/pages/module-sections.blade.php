@foreach($moduleSections as $section)
        @php
            $definition = config('content_modules.'.$section->key);
            $scope = ['page' => $page->slug, 'section_anchor' => $section->editor_anchor, 'section_part' => $section->editor_part];
            $titleField = app(\App\Content\PageEditor::class)->titleField($section->key);
            if ($titleField && isset($section->editor_field_keys) && ! in_array($titleField, $section->editor_field_keys, true)) {
                $titleField = null;
            }
        @endphp
        <details class="card mb-3 page-content-section" data-page-section id="{{ $section->editor_dom_id ?? 'section-'.$section->key }}">
            <summary class="card-header d-flex justify-content-between align-items-center gap-3"><span class="fw-semibold">{{ $section->editor_scope_title ?? $section->editor_title }}</span><span class="badge text-bg-light">{{ $section->contents->whereNull('deleted_at')->count() }} {{ $definition['repeatable'] ? 'items' : 'record' }}</span></summary>
            <div class="card-body" @if($definition['repeatable']) data-content-items="{{ route('admin.content.reorder', $section->key) }}" @endif>
                @if($section->pages->count() > 1)<p class="small text-muted">Shared content: changes also appear on other pages using this section.</p>@endif
                @if($definition['repeatable'] && $section->contents->whereNull('deleted_at')->count() > 1)<p class="small text-muted">Drag an item to change its position on the website.</p>@endif
                @foreach($section->contents as $entry)
                    @php
                        $entryData = $entry->contentData($definition);
                        $label = app(\App\Content\PageEditor::class)->preview($section, $entryData);
                    @endphp
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom py-3" @if($definition['repeatable'] && ! $entry->trashed()) draggable="true" data-content-id="{{ $entry->id }}" @endif>
                        <div><strong>{{ Str::limit(strip_tags($label), 100) }}</strong><div class="small text-muted">{{ $entry->trashed() ? 'In trash' : ($entry->is_visible ? 'Published' : 'Hidden') }}</div></div>
                        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                            @if($entry->trashed())
                                <form method="post" action="{{ route('admin.content.restore', [$section->key, $entry->id]) }}">@csrf<button class="btn btn-sm btn-outline-primary">Restore</button></form>
                            @else
                                @if($titleField)
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#quick-title-{{ $section->editor_dom_id ?? $section->key }}-{{ $entry->id }}" aria-expanded="false" aria-controls="quick-title-{{ $section->editor_dom_id ?? $section->key }}-{{ $entry->id }}">Edit title</button>
                                @endif
                                @if($definition['repeatable'])
                                @foreach(['duplicate' => 'Duplicate', $entry->is_visible ? 'hide' : 'show' => $entry->is_visible ? 'Hide' : 'Show'] as $action => $actionLabel)
                                <form method="post" action="{{ route('admin.content.action', [$section->key, $entry->id]) }}">@csrf<input type="hidden" name="action" value="{{ $action }}"><button class="btn btn-sm btn-outline-secondary">{{ $actionLabel }}</button></form>
                                @endforeach
                                @endif
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.content.edit', [$section->key, $entry->id] + $scope) }}">{{ $titleField ? 'Edit all content' : 'Edit' }}</a>
                                <form method="post" action="{{ route('admin.content.destroy', [$section->key, $entry->id]) }}" data-confirm="Move this content to trash?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
                            @endif
                        </div>
                        @if($titleField && ! $entry->trashed())
                        <form method="post" action="{{ route('admin.content.title', [$section->key, $entry->id]) }}" class="collapse w-100" id="quick-title-{{ $section->editor_dom_id ?? $section->key }}-{{ $entry->id }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="version" value="{{ $entry->editVersion() }}">
                            <label class="form-label small fw-semibold" for="quick-title-input-{{ $section->editor_dom_id ?? $section->key }}-{{ $entry->id }}">Title</label>
                            <div class="d-flex gap-2">
                                <input id="quick-title-input-{{ $section->editor_dom_id ?? $section->key }}-{{ $entry->id }}" class="form-control form-control-sm" name="title" value="{{ $entryData[$titleField] ?? '' }}" maxlength="255" required>
                                <button class="btn btn-sm btn-primary flex-shrink-0">Save title</button>
                            </div>
                            <div class="form-text">Changes only the title. Everything else stays as it is.</div>
                        </form>
                        @endif
                    </div>
                @endforeach
                @if($definition['repeatable'] || $section->contents->isEmpty())
                    <a class="btn btn-primary btn-sm mt-3" href="{{ route('admin.content.create', [$section->key] + $scope) }}">+ Add {{ $definition['repeatable'] ? 'item' : 'content' }}</a>
                @endif
            </div>
        </details>
    @endforeach
