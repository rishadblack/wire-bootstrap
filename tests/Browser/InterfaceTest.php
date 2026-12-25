<?php

const ACTIVE = 'document.activeElement.textContent.trim()';

it('gives every tabs instance its own ids and connects tabs with panels', function () {
    visit('/pages/ui')
        ->assertScript("document.querySelectorAll('[role=tab]').length", 6)
        ->assertScript("new Set([...document.querySelectorAll('[role=tab], [role=tabpanel]')].map((el) => el.id)).size", 12)
        ->assertScript(<<<'JS'
            [...document.querySelectorAll('[role=tab]')].every((tab) => {
                const panel = document.getElementById(tab.getAttribute('aria-controls'));

                return panel?.getAttribute('role') === 'tabpanel' && panel.getAttribute('aria-labelledby') === tab.id;
            })
            JS, true);
});

it('moves between tabs with the keyboard and keeps the tab after a re-render', function () {
    $selected = "[...document.querySelectorAll('#tabs-1 [role=tab]')].map((tab) => tab.getAttribute('aria-selected') + tab.tabIndex).join()";

    $page = visit('/pages/ui')->assertScript($selected, 'true0,false-1,false-1')->click('#tabs-1 [aria-selected=true]');

    $page->keys('#tabs-1 [aria-selected=true]', 'ArrowRight')->assertScript(ACTIVE, 'Quote')->assertVisible('Quote pane');
    $page->keys('#tabs-1 [aria-selected=true]', 'End')->assertScript(ACTIVE, 'Last');
    $page->keys('#tabs-1 [aria-selected=true]', 'ArrowRight')->assertScript(ACTIVE, 'Info');
    $page->keys('#tabs-1 [aria-selected=true]', 'ArrowLeft')->assertScript(ACTIVE, 'Last');
    $page->keys('#tabs-1 [aria-selected=true]', 'Home')->assertScript(ACTIVE, 'Info');
    $page->keys('#tabs-1 [aria-selected=true]', 'ArrowRight')
        ->assertScript($selected, 'false-1,true0,false-1')
        ->click('Bump')
        ->assertScript("document.getElementById('clicks').textContent", '1')
        ->assertScript($selected, 'false-1,true0,false-1')
        ->assertScript("document.querySelector('#tabs-1 .tab-pane.active').textContent", 'Quote pane')
        ->assertScript("document.querySelector('#tabs-2 .tab-pane.active').textContent", 'Info pane')
        ->assertNoJavaScriptErrors();
});

it('shows and hides the password from the keyboard', function () {
    $page = visit('/pages/ui')->assertAttribute('#secret', 'type', 'password')
        ->assertAttribute('#secret + button', 'aria-pressed', 'false')
        ->assertScript("document.querySelector('#secret + button').tabIndex", 0);

    $page->keys('#secret + button', 'Enter')
        ->assertAttribute('#secret', 'type', 'text')
        ->assertAttribute('#secret + button', 'aria-pressed', 'true');
});

it('follows the operating system while the theme is auto', function () {
    $theme = 'document.documentElement.dataset.bsTheme';
    $change = fn (bool $dark): string => <<<JS
        window.systemDark = JSON.parse('{$dark}' || '0') === 1;
        window.systemQueries.forEach((query) => query.dispatchEvent(new Event('change')));
        JS;

    config()->set('wire-bootstrap.theme.default', 'auto');

    $page = visit('/pages/ui?late=1')->assertScript('Boolean(window.Livewire?.first())', true);

    // Playwright's colour scheme cannot change after the page opened, so stand in for matchMedia.
    $page->script(<<<'JS'
        window.systemDark = false;
        window.systemQueries = [];
        window.matchMedia = () => {
            const query = new EventTarget();

            Object.defineProperty(query, 'matches', { get: () => window.systemDark });
            window.systemQueries.push(query);

            return query;
        };
        JS);
    $page->script("import('/dist/app.js')");

    $page->assertScript($theme, 'light')->assertVisible('#theme svg:first-of-type');
    $page->script($change(true));
    $page->assertScript($theme, 'dark')->assertVisible('#theme svg:last-of-type')
        ->click('#theme')->assertScript($theme, 'light');
    $page->script($change(true));

    expect($page->script($theme))->toBe('light');
});

it('replaces an image that fails to load by the initials', function () {
    visit('/pages/ui')
        ->assertScript("document.querySelectorAll('#broken img').length", 0)
        ->assertSeeIn('#broken', 'AL');
});
