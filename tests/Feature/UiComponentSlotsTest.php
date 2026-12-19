<?php

namespace Tests\Feature;

use Tests\TestCase;

class UiComponentSlotsTest extends TestCase
{
    public function test_card_renders_default_content_and_optional_named_slots(): void
    {
        $this->blade('<x-ui.card>Plain content</x-ui.card>')
            ->assertSee('Plain content')->assertDontSee('ui-card__header');

        $this->blade(<<<'BLADE'
            <x-ui.card title="Fallback">
                <x-slot:header>Custom header</x-slot:header>
                <x-slot:actions>Edit</x-slot:actions>
                <x-slot:body>Named body</x-slot:body>
                Default body
            </x-ui.card>
            BLADE)
            ->assertSeeInOrder(['Custom header', 'Edit', 'Named body', 'Default body'])
            ->assertDontSee('Fallback');
    }

    public function test_search_component_renders_a_functional_clear_control_and_linked_suggestions(): void
    {
        $this->blade('<x-ui.search id="students" :suggestions="[\'Ada Lovelace\']" /> @stack("scripts")')
            ->assertSee('list="students-suggestions"', false)
            ->assertSee('<datalist id="students-suggestions">', false)
            ->assertSee('class="ex-search__clear" aria-label="Clear search"', false)
            ->assertSee('hidden', false)
            ->assertSee('clearBtn.hidden = !input.value', false);

        $this->blade('<x-ui.search id="students" value="Ada" :clearable="false" />')
            ->assertSee('value="Ada"', false)
            ->assertDontSee('ex-search__clear');
    }

    public function test_page_header_and_filter_bar_render_with_or_without_named_slots(): void
    {
        $this->blade('<x-ui.page-header title="Overview" /><x-ui.filter-bar />')
            ->assertSee('Overview')->assertSee('Apply filters')->assertDontSee('ui-page-header__help');

        $this->blade(<<<'BLADE'
            <x-ui.page-header title="Overview">
                <x-slot:meta>Metadata</x-slot:meta>
                <x-slot:actions>Export</x-slot:actions>
                <x-slot:help><strong>Context</strong></x-slot:help>
            </x-ui.page-header>
            <x-ui.filter-bar>
                <x-slot:actions>Reset</x-slot:actions>
            </x-ui.filter-bar>
            BLADE)
            ->assertSeeInOrder(['Metadata', 'Export', '<strong>Context</strong>', 'Reset'], false);

        $this->blade('<x-ui.page-header title="Overview" help="Help text" />')->assertSee('<p>Help text</p>', false);
    }
}
