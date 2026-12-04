<form method="GET" action="{{ $action }}" class="toolbar" role="search">
    <div class="field">
        <label for="q">Search</label>
        <input id="q" type="search" name="q" value="{{ $search }}"
               placeholder="{{ $placeholder ?? 'Search…' }}">
    </div>
    <div class="toolbar-actions">
        <button type="submit" class="button primary small">Search</button>
        @if ($search !== '')
            <a href="{{ $action }}" class="button ghost small">Clear</a>
        @endif
    </div>
</form>
