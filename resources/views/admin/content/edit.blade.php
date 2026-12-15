@extends('admin.layout')
@section('title', $definition['title'])
@section('content')
<a href="{{ route('admin.pages.show', $page) }}#{{ request('section_part') ? 'section-'.$module.'-'.request('section_part') : '' }}" class="small">← Back to {{ $page->title }}</a>
<div class="admin-page-heading mt-3"><div><p class="admin-eyebrow">{{ $page->title }} &rsaquo; {{ $definition['title'] }}</p><h1>{{ $entry->exists ? 'Edit' : 'Add to' }} {{ $definition['title'] }}</h1><p class="text-muted">{{ $definition['title'] }}</p></div></div>
<form method="post" enctype="multipart/form-data" action="{{ $entry->exists ? route('admin.content.update', [$module, $entry->id]) : route('admin.content.store', $module) }}" data-content-form>
    <input type="hidden" name="section_anchor" value="{{ request('section_anchor') }}">
    <input type="hidden" name="section_part" value="{{ request('section_part') }}">
    <input type="hidden" name="page" value="{{ $page->slug }}">
    @csrf @if($entry->exists) @method('PUT') @endif
    <input type="hidden" name="version" value="{{ $entry->exists ? $entry->editVersion() : '' }}">
    <div class="row g-4">
        <div class="col-xl-9"><div class="card card-body admin-fields">
            @php($formData = old('data', $data))
            <p class="small text-muted">Fields follow the content order on the website, from top to bottom.</p>
            @foreach(collect($definition['fields'])->groupBy('editor_group', true) as $sectionName => $sectionFields)
            <details class="card mb-4" open><summary class="card-header"><strong>{{ $sectionName }}</strong> <span class="small text-muted">{{ Str::limit(strip_tags(collect($sectionFields)->map(fn($f, $k) => is_string($formData[$k] ?? null) ? $formData[$k] : '')->filter()->first() ?? ''), 60) }}</span></summary><div class="card-body">
            @foreach($sectionFields as $key => $field)
                @if(($field['editor_hidden'] ?? false) || ($module === 'nav' && ! in_array($key, ['img_media', 'img_alt', 'button_label', 'icon', 'destination'])))
                    <input type="hidden" name="data[{{ $key }}]" value="{{ $formData[$key] ?? '' }}">
                @else
                @include('admin.content.field', ['field' => $field, 'name' => 'data['.$key.']', 'path' => $key, 'value' => $formData[$key] ?? app(\App\Content\ContentRegistry::class)->emptyValue($field)])
                @endif
            @endforeach
            </div></details>
            @endforeach
        </div></div>
        <div class="col-xl-3"><div class="card card-body admin-save-panel">
            <h2 class="h6">Publishing</h2><p class="small text-muted">Saving updates this content on the live website.</p>
            <label class="form-label" for="sort-order">Position in the list</label><input type="number" min="0" max="1000000" id="sort-order" class="form-control mb-3" name="sort_order" value="{{ old('sort_order', $entry->sort_order ?? 100) }}" required>
            <p class="form-text">Smaller numbers appear first.</p>
            <input type="hidden" name="is_visible" value="{{ $definition['repeatable'] ? 0 : 1 }}">
            @if($definition['repeatable'])<div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="is_visible" value="1" id="is-visible" @checked(old('is_visible', $entry->is_visible ?? true))><label for="is-visible" class="form-check-label">Show on website</label></div>@endif
            <button class="btn btn-primary" type="submit">Save changes</button><a class="btn btn-link mt-2" href="{{ route('admin.pages.show', $page) }}">Cancel</a>
            <span class="small text-muted mt-3" data-dirty-status></span>
        </div></div>
    </div>
</form>
<datalist id="media-library">@foreach($media as $asset)<option value="{{ $asset->path }}">{{ $asset->name }}</option>@endforeach</datalist>
@endsection
