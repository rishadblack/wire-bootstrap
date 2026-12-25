<?php

/** The visible control's error state and the text its description points to. */
function announced(string $control): string
{
    return "((el) => el && [el.getAttribute('aria-invalid'), ...(el.getAttribute('aria-describedby') ?? '').split(' ').filter(Boolean)"
        .".map((id) => document.getElementById(id)?.textContent.trim() ?? 'missing')].join('|'))(document.querySelector('{$control}'))";
}

it('keeps the right options checked and shows the bound number when the server changes them', function () {
    $checked = "[...document.querySelectorAll('input:checked')].map((input) => input.value).join()";

    visit('/pages/fields')
        ->assertScript($checked, 'b,y')
        ->assertScript("document.querySelector('output').textContent", '80')
        ->click('Shrink')
        ->assertScript($checked, 'b,y')
        ->assertScript("document.querySelector('output').textContent", '20')
        ->assertNoJavaScriptErrors();
});

it('shows the spinner on a submit button while its form is saving', function () {
    $page = visit('/pages/fields')->assertScript("Boolean(document.querySelector('.ql-editor'))", true);

    $page->script("setTimeout(() => document.querySelector('#save').click(), 0)");
    $page->assertScript("getComputedStyle(document.querySelector('.wb-submit-loading')).display", 'inline')
        ->assertScript("getComputedStyle(document.querySelector('.wb-submit-idle')).display", 'none')
        ->assertScript("document.querySelectorAll('.is-invalid').length > 0", true)
        ->assertScript("getComputedStyle(document.querySelector('.wb-submit-loading')).display", 'none');
});

it('connects every kind of field with its error and help text', function () {
    visit('/pages/fields')
        ->assertScript("Boolean(document.querySelector('.ql-editor') && document.querySelector('#day')?._flatpickr)", true)
        ->click('#save')
        ->assertScript(announced('#name'), 'true|The name field is required.|Your full name')
        ->assertScript(announced('#day'), 'true|The day field is required.|Any day')
        ->assertScript(announced('.ql-editor'), 'true|The body field is required.|Some text')
        ->assertScript(announced('#secret'), 'true|The secret field is required.')
        ->assertScript("document.getElementById(document.querySelector('.ql-editor').getAttribute('aria-labelledby')).textContent.trim()", 'Body')
        ->assertNoJavaScriptErrors();
});

it('shows the progress of an upload and starts again from zero', function () {
    $page = visit('/pages/fields')->assertScript("Boolean(document.querySelector('.ql-editor'))", true);
    $bar = "document.querySelector('.progress-bar')";
    $send = fn (string $event, int $progress = 0): string => "document.querySelector('#upload').dispatchEvent(new CustomEvent('livewire-upload-{$event}', { bubbles: true, detail: { progress: {$progress} } }))";

    $page->script($send('start'));
    $page->script($send('progress', 40));
    $page->assertScript("{$bar}.style.width", '40%');
    $page->script($send('error'));
    $page->script($send('start'));
    $page->assertScript("{$bar}.style.width", '0%')
        ->assertScript("{$bar}.parentElement.offsetHeight > 0", true);
});
