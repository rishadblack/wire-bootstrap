<?php

const ANDROID = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36';

/** The flatpickr instance of a field, found through the element its label points to. */
function picker(string $id): string
{
    return "document.getElementById('{$id}')?._flatpickr";
}

/** The text the visitor sees in a field. */
function shown(string $id): string
{
    return "document.getElementById('{$id}')?.value ?? ''";
}

function bound(string $property): string
{
    return "Livewire.first().{$property}";
}

it('shows the display format and sends ISO values', function () {
    $page = visit('/pages/date')
        ->assertScript(shown('day'), '08-Oct-2026')
        ->assertScript(shown('at'), '08-Oct-2026 2:30 PM')
        ->assertScript(shown('clock'), '9:15 AM')
        ->assertScript(shown('stay'), '08-Oct-2026 to 12-Oct-2026')
        ->assertScript(shown('legacy'), '08-Oct-2026');

    $page->script(picker('day').'.setDate(new Date(2026, 9, 20), true)');
    $page->script(picker('at').'.setDate(new Date(2026, 9, 21, 16, 5), true)');
    $page->script(picker('clock').'.setDate(new Date(2026, 9, 21, 16, 5), true)');
    $page->script(picker('stay').'.setDate([new Date(2026, 9, 1), new Date(2026, 9, 3)], true)');
    $page->script(picker('legacy').'.setDate(new Date(2026, 9, 20), true)');

    $page->assertScript(bound('day'), '2026-10-20')
        ->assertScript(shown('day'), '20-Oct-2026')
        ->assertScript(bound('at'), '2026-10-21 16:05')
        ->assertScript(bound('clock'), '16:05')
        ->assertScript(bound('stay'), '2026-10-01 to 2026-10-03')
        ->assertScript(bound('legacy'), '20-Oct-2026')
        ->assertNoJavaScriptErrors();
});

it('reads display, ISO and serialized dates from the server without a time zone shift', function () {
    visit('/pages/date')->withTimezone('America/New_York')
        ->assertScript(shown('day'), '08-Oct-2026')
        ->click('From server')
        ->assertScript(shown('day'), '20-Oct-2026')
        ->assertScript(shown('at'), '21-Oct-2026 8:05 AM')
        ->assertScript(shown('clock'), '5:45 PM')
        ->assertScript(shown('stay'), '08-Nov-2026 to 09-Nov-2026')
        ->assertScript(shown('legacy'), '15-Dec-2026')
        ->click('Make empty')
        ->assertScript(shown('day'), '')
        ->assertNoJavaScriptErrors();
});

it('keeps the range value the same in every language', function () {
    config()->set('wire-bootstrap.date.flatpickr', ['locale' => ['rangeSeparator' => ' au ']]);

    $page = visit('/pages/date')->assertScript(shown('stay'), '08-Oct-2026 au 12-Oct-2026');

    $page->script(picker('stay').'.setDate([new Date(2026, 9, 1), new Date(2026, 9, 3)], true)');
    $page->assertScript(shown('stay'), '01-Oct-2026 au 03-Oct-2026')
        ->assertScript(bound('stay'), '2026-10-01 to 2026-10-03');
});

it('follows re-rendered limits and keeps showing a saved date outside them', function () {
    visit('/pages/date')
        ->assertScript(picker('day').'.isEnabled(new Date(2026, 9, 9))', true)
        ->assertScript(picker('day').'.isEnabled(new Date(2026, 8, 30))', false)
        ->click('Narrow')
        ->assertScript(picker('day').'.isEnabled(new Date(2026, 9, 9))', false)
        ->assertScript(picker('day').'.isEnabled(new Date(2026, 9, 21))', false)
        ->assertScript(picker('day').'.isEnabled(new Date(2026, 9, 22))', true)
        ->assertScript(shown('day'), '08-Oct-2026')
        ->assertScript(bound('day'), '2026-10-08')
        ->click('Widen')
        ->assertScript(picker('day').'.isEnabled(new Date(2026, 9, 21))', true)
        ->assertScript(picker('day').'.selectedDates.length', 1)
        ->click('Outside')
        ->assertScript(shown('day'), '05-Jan-2026')
        ->assertScript(bound('day'), '2026-01-05')
        ->click('Make empty')
        ->assertScript(shown('day'), '')
        ->click('From server')
        ->click('Other format')
        ->assertScript(shown('day'), '20/10/2026')
        ->assertNoJavaScriptErrors();
});

it('limits the time in time-only fields and in dates with a time', function () {
    $page = visit('/pages/date')->assertScript(shown('clock'), '9:15 AM');

    $page->assertScript(picker('clock').'.config.minTime.getHours()', 9)
        ->assertScript(picker('clock').'.config.maxTime.getMinutes()', 30)
        ->assertScript(picker('at').'.config.minDate.getHours()', 10)
        ->assertScript(picker('at').'.config.minDate.getMinutes()', 20)
        // The last day counts until midnight.
        ->assertScript(picker('at').'.isEnabled(new Date(2026, 11, 31, 22, 0), false)', true);
});

it('keeps the label, focus target and invalid state on the visible input', function () {
    visit('/pages/date')
        ->assertScript(shown('day'), '08-Oct-2026')
        ->assertScript("document.querySelector('label[for=day]').control.type", 'text')
        ->assertScript("document.querySelectorAll('[id=day]').length", 1)
        ->click('Check')
        ->assertSee('Pick another day.')
        ->assertScript("document.getElementById('day').classList.contains('is-invalid')", true)
        ->assertAttribute('#day', 'aria-invalid', 'true')
        ->click('Narrow')
        ->assertDontSee('Pick another day.')
        ->assertScript("document.getElementById('day').classList.contains('is-invalid')", false)
        ->assertAttributeMissing('#day', 'aria-invalid');
});

it('reports a blur binding when the calendar closes', function () {
    $page = visit('/pages/date')->assertScript("Boolean(document.getElementById('blur')?._flatpickr)", true);

    $page->script("document.getElementById('blur').focus(); ".picker('blur').'.setDate(new Date(2026, 9, 20), true); '.picker('blur').'.close()');
    $page->assertScript("document.getElementById('blurred').textContent", '2026-10-20');
});

it('gives the native mobile input the label, limits and invalid state', function () {
    $page = visit('/pages/date')->withUserAgent(ANDROID)
        ->assertScript("document.getElementById('day').type", 'date')
        ->assertScript("document.querySelector('label[for=day]').control.type", 'date')
        ->assertScript("document.getElementById('day').tabIndex", 0)
        ->assertScript(shown('day'), '2026-10-08')
        ->assertAttribute('#day', 'min', '2026-10-01')
        ->assertAttribute('#at', 'min', '2026-10-08T10:20')
        ->assertAttribute('#clock', 'max', '18:30');

    $page->script("const day = document.getElementById('day'); day.value = '2026-10-23'; day.dispatchEvent(new Event('change'))");
    $page->assertScript(bound('day'), '2026-10-23')
        ->click('Outside')
        ->assertScript(shown('day'), '2026-01-05')
        ->click('Check')
        ->assertSee('Pick another day.')
        ->assertScript("document.getElementById('day').classList.contains('is-invalid')", true)
        ->assertNoJavaScriptErrors();
});

it('leaves nothing behind when the field is removed', function () {
    $page = visit('/pages/date')->assertScript(shown('day'), '08-Oct-2026');
    $calendars = $page->script("document.querySelectorAll('.flatpickr-calendar').length");

    $page->click('Hide')
        ->assertScript("document.getElementById('day') === null", true)
        ->assertScript("document.querySelectorAll('.flatpickr-calendar').length", $calendars - 1)
        ->click('From server')
        ->assertScript(shown('legacy'), '15-Dec-2026')
        ->assertNoJavaScriptErrors();
});
