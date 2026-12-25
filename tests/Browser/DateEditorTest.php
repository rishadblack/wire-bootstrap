<?php

const PICKER = "document.querySelector('#day')?._flatpickr";

/** The selected dates as "2026-10-08,2026-10-09", or "" while the picker is not ready. */
const SELECTED = '(('.PICKER.')?.selectedDates ?? []).map((date) => '.PICKER.".formatDate(date, 'Y-m-d')).join()";

const EDITOR = "document.querySelector('.ql-editor')?.innerHTML";

it('opens the calendar on the bound date and follows the server', function () {
    visit('/pages/date-editor')
        ->assertScript(SELECTED, '2026-10-08')
        ->click('Change')
        ->assertScript(SELECTED, '2026-12-15')
        ->click('Clear all')
        ->assertScript(SELECTED, '')
        ->assertScript("document.querySelector('#day').value", '')
        ->assertNoJavaScriptErrors();
});

it('sends a picked date and still follows later server changes', function () {
    $page = visit('/pages/date-editor')->assertScript(SELECTED, '2026-10-08');

    $page->script(PICKER.'.setDate(new Date(2026, 9, 20), true)');
    $page->assertScript('Boolean(Livewire.first().day.match(/20/))', true)
        ->click('Change')
        ->assertScript(SELECTED, '2026-12-15')
        ->assertNoJavaScriptErrors();
});

it('disables a single date at runtime without touching the others', function () {
    visit('/pages/date-editor')
        ->assertScript(SELECTED, '2026-10-08')
        ->click('Disable one day')
        ->assertScript(PICKER.'.isEnabled(new Date(2026, 11, 28))', false)
        ->assertScript(PICKER.'.isEnabled(new Date(2026, 11, 27))', true)
        ->assertScript(SELECTED, '2026-10-08')
        ->assertNoJavaScriptErrors();
});

it('shows content the server sets and never writes the old text back', function () {
    visit('/pages/date-editor')
        ->assertScript(EDITOR, '<p>First</p>')
        ->click('Change')
        ->assertScript(EDITOR, '<p>Second</p>')
        ->click('.ql-editor')
        ->keys('.ql-editor', 'X')
        ->assertScript("Livewire.first().body.includes('X')", true)
        ->assertScript("Livewire.first().body.includes('First')", false)
        ->click('Clear all')
        ->assertScript(EDITOR, '<p><br></p>')
        ->assertNoJavaScriptErrors();
});

it('keeps one toolbar and a working editor after navigating back', function () {
    $page = visit('/pages/date-editor')->assertScript(EDITOR, '<p>First</p>');

    $page->click('Navigate')->assertQueryStringHas('again', '1');
    $page->script('history.back()');
    $page->assertQueryStringMissing('again')
        ->assertScript("document.querySelectorAll('.ql-toolbar').length", 1)
        ->assertScript("document.getElementById('day').value", '08-Oct-2026')
        ->assertScript("document.querySelectorAll('.wb-date input').length", 4)
        ->click('Change')
        ->assertScript(EDITOR, '<p>Second</p>')
        ->assertNoJavaScriptErrors();
});
