<?php

const DAY_TEXT = "document.getElementById('day')?.value ?? ''";
const EDITOR_TEXT = "document.querySelector('.ql-editor')?.textContent ?? ''";
const LIBRARIES = "performance.getEntriesByType('resource').map((entry) => entry.name.split('/').pop())"
    .".filter((name) => ['flatpickr.js', 'quill.js'].includes(name)).sort().join()";

it('loads flatpickr and quill only when a field needs them', function () {
    visit('/pages/date')
        ->assertScript(DAY_TEXT, '08-Oct-2026')
        ->assertScript(LIBRARIES, 'flatpickr.js');
});

it('uses the server value that arrived while the libraries were loading', function () {
    $page = visit('/pages/date-editor?gate=1')
        ->assertScript("Boolean(document.querySelector('[x-data=wbDatepicker]')?._x_dataStack?.[0].init)", true)
        ->click('Change')
        ->assertScript('Livewire.first().day', '15-Dec-2026')
        ->click('Disable one day');

    $page->script('openGate()');
    $page->assertScript(DAY_TEXT, '15-Dec-2026')
        ->assertScript(EDITOR_TEXT, 'Second')
        ->assertScript("document.getElementById('day')._flatpickr.isEnabled(new Date(2026, 11, 28))", false)
        ->assertNoJavaScriptErrors();
});

it('ignores a library that arrives after its field is gone', function () {
    $page = visit('/pages/date?gate=1')
        ->assertScript("Boolean(document.querySelector('[x-data=wbDatepicker]')?._x_dataStack?.[0].init)", true)
        ->click('Hide')
        ->assertScript("document.getElementById('day') === null", true);

    $page->script('openGate()');
    $page->assertScript("document.getElementById('legacy').value", '08-Oct-2026')
        ->assertScript("document.querySelectorAll('.flatpickr-calendar').length", 5)
        ->assertNoJavaScriptErrors();
});

it('falls back to plain fields with one warning per library, and tries again later', function () {
    config()->set('browser-test.failing', ['flatpickr.js', 'quill.js']);

    // Two date fields and one editor on a page that counts warnings before the script starts.
    $page = visit('/pages/date-editor?late=1')->assertScript('Boolean(window.Livewire?.first())', true);
    $page->script('window.warnings = []; console.warn = (text) => window.warnings.push(text)');
    $page->script("import('/dist/app.js')");
    $page->assertVisible('.wb-editor textarea')
        ->assertScript("window.warnings.filter((text) => String(text).startsWith('[wire-bootstrap]')).length", 2);

    $page->assertScript("document.querySelector('.wb-editor textarea').value", '<p>First</p>')
        ->assertScript("document.getElementById('day').value", '08-Oct-2026');

    $page->script("const area = document.querySelector('.wb-editor textarea'); area.value = 'Plain'; area.dispatchEvent(new Event('input', { bubbles: true }))");
    $page->assertScript('Livewire.first().body', 'Plain');

    config()->set('browser-test.failing', []);

    $page->click('Navigate')->assertQueryStringHas('again', '1')
        ->assertScript("Boolean(document.getElementById('day')?._flatpickr)", true)
        ->assertScript(EDITOR_TEXT, 'First');
});

it('sets up the fields already on the page when the script loads late', function () {
    $page = visit('/pages/ui?late=1')->assertScript('Boolean(window.Livewire?.first())', true);

    $page->script("import('/dist/app.js')");
    $page->assertScript(DAY_TEXT, '08-Oct-2026')
        ->assertScript(EDITOR_TEXT, 'First')
        ->click('#tabs-1 [role=tab]:has-text("Last")')
        ->assertSeeIn('#tabs-1', 'Last pane')
        ->click('Bump')
        ->assertScript("document.getElementById('clicks').textContent", '1')
        ->assertScript("document.querySelectorAll('.ql-toolbar').length", 1);
});
