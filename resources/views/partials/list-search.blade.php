<form method="GET" action="{{ $action }}" class="toolbar" role="search" data-live-search>
    <div class="field">
        <label for="q">Search</label>
        <input id="q" type="search" name="q" value="{{ $search }}"
               placeholder="{{ $placeholder ?? 'Search…' }}"
               autocomplete="off" data-search-input>
    </div>
    <div class="toolbar-actions">
        <button type="submit" class="button primary small">Search</button>
        @if ($search !== '')
            <a href="{{ $action }}" class="button ghost small">Clear</a>
        @endif
    </div>
</form>

@once
    <script>
        // Type to search: submit the form automatically a moment after the
        // typing stops, so Enter is never required.
        (function () {
            var forms = document.querySelectorAll('form[data-live-search]');

            forms.forEach(function (form) {
                var input = form.querySelector('[data-search-input]');
                if (!input) {
                    return;
                }

                var timer = null;
                var lastSubmitted = input.value.trim();

                function submitSoon() {
                    clearTimeout(timer);
                    timer = setTimeout(function () {
                        var value = input.value.trim();

                        if (value === lastSubmitted) {
                            return;
                        }

                        lastSubmitted = value;
                        form.requestSubmit ? form.requestSubmit() : form.submit();
                    }, 400);
                }

                input.addEventListener('input', submitSoon);
                input.addEventListener('search', submitSoon);

                // Enter submits immediately and immediately refreshes; type to
                // search handles the rest on its own.
                form.addEventListener('submit', function () {
                    clearTimeout(timer);
                    lastSubmitted = input.value.trim();
                });
            });

            // After the results reload, put the cursor back in the box so the
            // user can keep refining the term.
            var active = document.querySelector('form[data-live-search] [data-search-input]');
            if (active && active.value !== '' && document.activeElement === document.body) {
                active.focus();
                var end = active.value.length;
                active.setSelectionRange(end, end);
            }
        })();
    </script>
@endonce
