<?php

/** How often the policy blocked something since the page opened. */
const VIOLATIONS = <<<'JS'
    new Promise((resolve) => {
        const observer = new ReportingObserver((reports) => resolve(reports.length), { types: ['csp-violation'], buffered: true });

        observer.observe();
        setTimeout(() => resolve(0), 300);
    })
    JS;

beforeEach(function () {
    config()->set('livewire.csp_safe', true);
    $this->withoutVite();
});

it('works under a policy without unsafe-eval and unsafe-inline', function () {
    $page = visit('/csp/ui')
        ->assertScript("document.getElementById('day')?.value ?? ''", '08-Oct-2026')
        ->assertScript("document.querySelector('.ql-editor')?.textContent ?? ''", 'First');

    $page->click('#tabs-1 [role=tab]:has-text("Last")')
        ->assertScript("document.querySelector('#tabs-1 .tab-pane.active').textContent", 'Last pane')
        ->click('#secret + button')
        ->assertAttribute('#secret', 'type', 'text')
        ->click('#theme')
        ->assertScript('document.documentElement.dataset.bsTheme', 'dark')
        ->assertScript("document.querySelectorAll('#broken img').length", 0);

    $page->click('#code')->typeSlowly('#code', '123')->typeSlowly('#code-2', '45')
        ->assertScript('Livewire.first().code', '12345');

    $page->click('#pin button:has-text("7")')->click('#pin button:has-text("0")')
        ->assertScript('Livewire.first().pin', '70')
        ->assertScript("document.querySelectorAll('#pin .is-filled').length", 2);

    $page->script("document.getElementById('day')._flatpickr.setDate(new Date(2026, 9, 20), true)");
    $page->assertScript('Livewire.first().day', '2026-10-20')
        ->click('Bump')
        ->assertScript("document.getElementById('clicks').textContent", '1')
        ->assertNoJavaScriptErrors()
        ->assertScript(VIOLATIONS, 0)
        // Without this the test would also pass with no policy in force. The timer leaves Playwright's own scope,
        // where eval is always allowed.
        ->assertScript(<<<'JS'
            new Promise((resolve) => setTimeout(() => {
                try {
                    resolve(new Function('return "allowed"')());
                } catch {
                    resolve('blocked');
                }
            }))
            JS, 'blocked')
        ->assertScript(VIOLATIONS, 1);
});

it('runs the remaining fields under the same policy', function () {
    visit('/csp/fields')
        ->assertScript("document.querySelector('output')?.textContent", '80')
        ->click('Shrink')
        ->assertScript("document.querySelector('output').textContent", '20')
        ->assertNoJavaScriptErrors()
        ->assertScript(VIOLATIONS, 0);
});
