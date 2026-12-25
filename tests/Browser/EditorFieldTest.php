<?php

/** Paste HTML into the editor inside the given element, as the clipboard would. */
function paste(string $selector, string $html): string
{
    $html = json_encode($html, JSON_HEX_APOS | JSON_HEX_QUOT);

    return <<<JS
        (() => {
            const root = document.querySelector('{$selector} .ql-editor');
            const data = new DataTransfer();

            data.setData('text/html', {$html});
            root.focus();
            root.dispatchEvent(new ClipboardEvent('paste', { clipboardData: data, bubbles: true, cancelable: true }));
        })()
        JS;
}

/** Drop a PNG file on the editor inside the given element. */
function dropImage(string $selector): string
{
    return <<<JS
        (() => {
            const root = document.querySelector('{$selector} .ql-editor');
            const data = new DataTransfer();
            const box = root.getBoundingClientRect();

            data.items.add(new File([new Uint8Array([137, 80, 78, 71])], 'a.png', { type: 'image/png' }));
            root.dispatchEvent(new DragEvent('drop', {
                dataTransfer: data, clientX: box.left + 20, clientY: box.top + 20, bubbles: true, cancelable: true,
            }));
        })()
        JS;
}

const PASTED = '<p>Kept <strong>bold</strong></p><img src="/a.png"><iframe class="ql-video" src="https://example.com/v"></iframe><p>After</p>';

it('drops pasted images and frames the toolbar does not offer', function () {
    $page = visit('/pages/editor')->assertScript("document.querySelector('#plain .ql-editor')?.textContent", 'First');

    $page->script(paste('#plain', PASTED));
    $page->assertScript("document.querySelector('#plain .ql-editor strong')?.textContent", 'bold')
        ->assertScript("document.querySelectorAll('#plain .ql-editor :is(img, iframe)').length", 0)
        ->assertScript("Livewire.first().body.includes('After')", true)
        ->assertScript('/<img|<iframe/.test(Livewire.first().body)', false);
});

it('keeps what the toolbar offers and what the formats prop adds', function () {
    $page = visit('/pages/editor')->assertScript("Boolean(document.querySelector('#media .ql-editor'))", true);

    $page->script(paste('#media', PASTED.'<h2>Title</h2>'));
    $page->assertScript("document.querySelectorAll('#media .ql-editor img').length", 1)
        ->assertScript("document.querySelectorAll('#media .ql-editor iframe').length", 1)
        ->assertScript("document.querySelectorAll('#media .ql-editor h2').length", 0)
        ->assertNoJavaScriptErrors();
});

it('never embeds a dropped image', function () {
    $page = visit('/pages/editor')->assertScript("Boolean(document.querySelector('#media .ql-editor'))", true);

    $page->script(dropImage('#media'));
    $page->wait(0.5);

    expect($page->script("document.querySelectorAll('#media .ql-editor img').length"))->toBe(0);
});

it('inserts a table from the document toolbar', function () {
    $page = visit('/pages/editor')->assertScript("Boolean(document.querySelector('#plain .ql-editor'))", true);

    $page->click('#plain .ql-editor')->click('#plain button.ql-table')
        ->assertScript("document.querySelectorAll('#plain .ql-editor td').length", 9)
        ->assertNoJavaScriptErrors();
});

it('follows read-only on re-render', function () {
    visit('/pages/editor')
        ->assertScript("document.querySelector('#plain .ql-editor')?.isContentEditable", true)
        ->click('Lock')
        ->assertScript("document.querySelector('#plain .ql-editor').isContentEditable", false)
        ->click('Lock')
        ->assertScript("document.querySelector('#plain .ql-editor').isContentEditable", true);
});
