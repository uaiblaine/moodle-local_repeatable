<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_repeatable\local;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * Two promises of styles.css that no other gate reads: every text of the accordion is readable, and the edit widget's
 * table fits a narrow screen.
 *
 * @package    local_repeatable
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class widget_css_test extends \basic_testcase {
    /**
     * The stylesheet without its comments.
     *
     * @return string
     */
    private function css(): string {
        return (string) preg_replace('~/\*.*?\*/~s', '', (string) file_get_contents(dirname(__DIR__, 2) . '/styles.css'));
    }

    /**
     * The dim ink, about 3:1 on the accordion's own background, colours decoration only: the dot between two values.
     */
    public function test_the_dim_ink_never_colours_text(): void {
        $css = $this->css();
        $this->assertSame(1, preg_match_all('~([^{}]+)\{[^{}]*color:\s*var\(--pfr-text-dim\)~', $css, $users));
        $this->assertSame('.local-repeatable-subline-dot', trim($users[1][0]));

        // The dot is hidden from readers of text, and the line that names the last synchronisation reads the muted ink.
        $template = (string) file_get_contents(dirname(__DIR__, 2) . '/templates/display_accordion.mustache');
        $this->assertMatchesRegularExpression('~class="local-repeatable-subline-dot"[^>]*aria-hidden="true"~', $template);
        $this->assertSame(1, preg_match('~\.local-repeatable-sync\s*\{([^}]*)\}~', $css, $sync));
        $this->assertStringContainsString('color: var(--pfr-text-muted);', $sync[1]);
    }

    /**
     * On a narrow screen each set is a block of labelled inputs, one under the other, instead of a row wider than the page.
     */
    public function test_the_edit_table_stacks_on_a_narrow_screen(): void {
        $css = $this->css();
        $this->assertSame(1, preg_match('~@media \(max-width: 767\.98px\) \{(.*?)\n\}~s', $css, $media));
        $narrow = $media[1];

        $wrapper = '.local-repeatable-table-wrapper';
        $this->assertSame(1, preg_match('~([^{}]*)\{\s*display: block;\s*\}~', $narrow, $blocks));
        $stacked = array_map('trim', explode(',', $blocks[1]));
        foreach (['table', 'tbody', 'tr', 'th', 'td'] as $element) {
            $this->assertContains("{$wrapper} {$element}", $stacked);
        }
        // The column names leave with the head, so each input shows its own label. Only a wide screen hides it, by the
        // plugin's class: core's accesshide is all !important, and no rule here could show it again.
        $this->assertMatchesRegularExpression('~\.local-repeatable-table-wrapper thead \{\s*display: none;~', $narrow);
        $hidden = '~\.local-repeatable-set \.local-repeatable-cell-label \{[^}]*position: absolute;~';
        $this->assertSame(1, preg_match('~@media \(min-width: 768px\) \{(.*?)\n\}~s', $css, $wide));
        $this->assertMatchesRegularExpression($hidden, $wide[1]);
        $this->assertSame(1, preg_match_all($hidden, $css));
        $module = (string) file_get_contents(dirname(__DIR__, 2) . '/amd/src/repeatable.js');
        $this->assertStringContainsString("label.className = 'local-repeatable-cell-label", $module);
        $this->assertStringNotContainsString('accesshide', $module);
        // The wrapper never scrolls: a scroll container would hold the sticky head and leave the suggestions behind.
        $this->assertStringNotContainsString('overflow', $narrow);
    }
}
