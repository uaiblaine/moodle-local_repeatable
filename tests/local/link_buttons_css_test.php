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

/**
 * The plugin's own .btn-link controls carry no underline, at rest or hovered, in either colour mode: one rule at the
 * end of styles.css lists them, outweighs core's dark-mode underline of a region's links and Bootstrap's hover, and
 * every btn-link the plugin's markup draws is in that list.
 *
 * They are actions standing on their own, never a link inside prose: WCAG 1.4.1 asks a cue other than colour only of
 * the latter, and the focus ring marks the keyboard.
 *
 * Test metadata stays in docblocks while 405 is supported (moodle-cs cannot see attributes there).
 *
 * @package    local_repeatable
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 *
 * @coversNothing
 */
final class link_buttons_css_test extends \advanced_testcase {
    /** @var string The two ids every page's content sits under. */
    private const PAGE = '#page-wrapper #page';

    /**
     * What tells each kind of link button apart in the markup, and the selector that covers it.
     *
     * @return array marker => selector, without a pseudo-class.
     */
    private static function covered(): array {
        return [
            "dataset.action = 'removeset'" => self::PAGE . ' .local-repeatable-set .btn-link[data-action="removeset"]',
        ];
    }

    /**
     * The stylesheet's text.
     *
     * @return string
     */
    private function css(): string {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/styles.css');
    }

    /**
     * The link buttons' rules: the rest rule and the hover rule, as selector lists and bodies.
     *
     * @return array [rest selectors, rest body, hover selectors, hover body].
     */
    private function rules(): array {
        $rest = '~^(' . preg_quote(self::PAGE, '~') . ' [^{:]*,\n\.modal [^{:]*)\s*\{\n(.*?)\n\}\n~ms';
        $hover = '~^(' . preg_quote(self::PAGE, '~') . ' [^{]*:hover,\n[^{]*)\{\n(.*?)\n\}\n~ms';
        $this->assertSame(1, preg_match($rest, $this->css(), $one), 'The rest rule is one top-level rule of styles.css.');
        $this->assertSame(1, preg_match($hover, $this->css(), $two), 'The hover rule is one top-level rule of styles.css.');
        return [
            array_map('trim', explode(",\n", trim($one[1]))),
            $one[2],
            array_map('trim', explode(",\n", trim($two[1]))),
            $two[2],
        ];
    }

    /**
     * Every .btn-link the plugin's templates and client code draw is one of the kinds the rule lists.
     *
     * @return void
     */
    public function test_every_link_button_the_plugin_draws_is_in_the_list(): void {
        [$selectors] = $this->rules();
        $root = dirname(__DIR__, 2);
        $files = [];
        foreach (['templates', 'amd/src', 'classes'] as $dir) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $dir));
            foreach ($iterator as $file) {
                if ($file->isFile() && preg_match('~\.(mustache|tsx?|js|php)$~', $file->getFilename())) {
                    $files[] = $file->getPathname();
                }
            }
        }
        $found = 0;
        foreach ($files as $path) {
            $lines = file($path);
            foreach ($lines as $number => $line) {
                if (!preg_match('~class(?:Name)?\s*=\s*["\'][^"\']*\bbtn-link\b~', $line)) {
                    continue;
                }
                $found++;
                $where = substr($path, strlen($root) + 1) . ':' . ($number + 1);
                // The marker sits within the few lines that build the control.
                $window = implode('', array_slice($lines, $number, 3));
                $kinds = array_filter(
                    self::covered(),
                    fn(string $marker): bool => str_contains($window, $marker),
                    ARRAY_FILTER_USE_KEY
                );
                $this->assertCount(1, $kinds, "{$where} draws a btn-link the link buttons' rule does not list.");
                $this->assertContains(reset($kinds), $selectors, "{$where}: its kind's selector is in the rule.");
            }
        }
        $this->assertGreaterThanOrEqual(1, $found, 'Precondition: the scan finds the btn-links the plugin draws today.');
    }

    /**
     * The rule takes the underline off at rest and hovered; each selector under #page outweighs core's dark-mode
     * underline and each one outweighs Bootstrap's hover; the dialogue's twin is listed.
     *
     * @return void
     */
    public function test_the_rule_outweighs_core_and_bootstrap(): void {
        [$selectors, $rest, $hovers, $hover] = $this->rules();
        $this->assertSame('    text-decoration: none;', $rest);
        $this->assertSame('    text-decoration: none;', $hover);
        $this->assertStringNotContainsString('underline', $rest . $hover);

        $cores = $this->cores_dark_underline('#region-main');
        $bootstrap = self::specificity('.btn-link:hover');
        $this->assertSame([0, 2, 0], $bootstrap, 'Bootstrap\'s hover underline of a .btn-link.');
        $page = 0;
        $modal = 0;
        foreach ($selectors as $selector) {
            if (str_starts_with($selector, self::PAGE . ' ')) {
                $page++;
                $this->assertGreaterThan(0, self::specificity($selector) <=> $cores, "{$selector} outweighs core's underline.");
            } else {
                $modal++;
                $this->assertStringStartsWith('.modal ', $selector, 'A selector outside #page is a dialogue\'s.');
            }
            $this->assertContains($selector . ':hover', $hovers);
            $this->assertContains($selector . ':focus', $hovers);
            $this->assertGreaterThan(
                0,
                self::specificity($selector . ':hover') <=> $bootstrap,
                "{$selector} outweighs the hover."
            );
        }
        $this->assertSame(1, $page, 'Precondition: the selector under #page.');
        $this->assertSame(1, $modal, 'Precondition: the selector in a dialogue.');
    }

    /**
     * A selector's specificity as [ids, classes, elements]: an attribute and a pseudo-class count as a class, a :not()
     * counts as its argument, and the universal selector and the combinators count nothing.
     *
     * @param string $selector One complex selector, no list.
     * @return int[]
     */
    private static function specificity(string $selector): array {
        $total = [0, 0, 0];
        while (preg_match('~:not\(([^()]*)\)~', $selector, $not)) {
            $inner = self::specificity($not[1]);
            foreach ($inner as $i => $count) {
                $total[$i] += $count;
            }
            $selector = str_replace($not[0], ' ', $selector);
        }
        $selector = (string) preg_replace('~\[[^\]]*\]~', ' .attr ', $selector);
        $total[0] += preg_match_all('~#[\w-]+~', $selector);
        $total[1] += preg_match_all('~\.[\w-]+|:(?!:)[\w-]+~', $selector);
        $total[2] += preg_match_all('/(?:^|[\s>+~])([a-z][\w-]*)/i', $selector);
        return $total;
    }

    /**
     * The weight a rule must outweigh: core's dark-mode underline of a region's links, read from core's stylesheet in
     * either spelling 5.3 has shipped. Moodle 5.2 and older have no dark mode, so there is no stylesheet to read and
     * the weight of today's 5.3 selector, which the rule must hold unchanged on that branch, is the constant.
     *
     * Core's rule (theme/boost/scss/moodle/dark.scss) underlines the links of #page-header, #region-main and
     * #page-footer. Up to 5.3.1+ of 2026-11-17 it spared every .btn, at (1,6,1); from 5.3.1+ of 2026-12-03 it spares a
     * .btn but a .btn-link, and a .btn-icon, at (1,8,1).
     *
     * @param string $region The id core's rule names, with its '#'.
     * @return int[] The three counts of today's selector under that id, ids first: [1, 8, 1].
     */
    private function cores_dark_underline(string $region): array {
        global $CFG;
        $path = $CFG->dirroot . '/theme/boost/scss/moodle/dark.scss';
        $new = 'a:not(.btn:not(.btn-link)):not(.nav-link):not(.dropdown-item):not(.list-group-item):not(.page-link)'
            . ':not(.btn-icon)';
        $this->assertSame([0, 2, 0], self::specificity(':not(.btn:not(.btn-link))'), 'A nested :not() counts its argument.');
        $weight = self::specificity('[data-bs-theme="dark"] ' . $region . ' ' . $new);
        $this->assertSame([1, 8, 1], $weight, 'The helper reads core\'s weight as a browser does.');
        if (!file_exists($path)) {
            // Moodle 5.2: no dark mode, nothing of core's to outweigh but Bootstrap's hover.
            $this->assertFileDoesNotExist($path);
            return $weight;
        }
        $core = (string) file_get_contents($path);
        $old = 'a:not(.btn):not(.nav-link):not(.dropdown-item):not(.list-group-item):not(.page-link)';
        $spelt = [
            $old . " {\n            text-decoration: underline;",
            "a:not(.btn:not(.btn-link)),\n        button.btn-link {\n"
                . "            &:not(.nav-link):not(.dropdown-item):not(.list-group-item):not(.page-link):not(.btn-icon) {\n"
                . "                text-decoration: underline;",
        ];
        $this->assertTrue(
            str_contains($core, $spelt[0]) || str_contains($core, $spelt[1]),
            "Precondition: core's dark-mode underline of links, in one of the two spellings 5.3 has shipped."
        );
        $this->assertStringContainsString("    {$region},\n", $core, "Precondition: core's rule reaches {$region}.");
        return $weight;
    }
}
