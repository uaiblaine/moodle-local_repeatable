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

namespace local_repeatable\local\bridge;

/**
 * Tests for the bridge to customfield_pattern.
 *
 * Metadata stays in docblocks: the engine will support Moodle 4.5, whose moodle-cs cannot read
 * PHPUnit attributes. The tests that need customfield_pattern skip without it, and the ones that
 * describe its absence skip with it: each CI leg runs one half (customfield_pattern installs on
 * Moodle 5.1 and later only).
 *
 * @package    local_repeatable
 * @category   test
 * @covers     \local_repeatable\local\bridge\pattern
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pattern_test extends \advanced_testcase {
    /**
     * A column's configuration keeps the known settings that are scalars, as trimmed strings.
     */
    public function test_config(): void {
        $this->assertSame(
            ['preset' => 'custom', 'mask' => 'AA-99', 'regex' => '1', 'storeformat' => 'raw'],
            pattern::config(['mode' => 'pattern', 'pattern' => [
                'storeformat' => 'raw',
                'preset' => ' custom ',
                'mask' => 'AA-99',
                'regex' => 1,
                'regexerror' => ['not', 'a', 'string'],
                'future' => 'ignored',
            ]])
        );
        $this->assertSame([], pattern::config(['mode' => 'pattern']));
        $this->assertSame([], pattern::config(['mode' => 'pattern', 'pattern' => 'cpf']));
    }

    /**
     * Without customfield_pattern nothing is checked, changed or formatted.
     */
    public function test_without_the_plugin(): void {
        if (pattern::available()) {
            $this->markTestSkipped('customfield_pattern is installed; its absence is tested on Moodle 4.5 and 5.0.');
        }
        $config = ['preset' => 'cpf', 'storeformat' => 'raw'];

        $this->assertNull(pattern::validate($config, '529.982.247-24'));
        $this->assertSame('529.982.247-25', pattern::normalise($config, '529.982.247-25'));
        $this->assertSame('52998224725', pattern::format($config, '52998224725'));
        $this->assertSame([], pattern::input_attributes($config));
        $this->assertSame([], pattern::config_errors(['preset' => 'nonsense']));
        $this->assertSame([], pattern::presets());
    }

    /**
     * With customfield_pattern every call is its API's answer.
     */
    public function test_with_the_plugin(): void {
        if (!pattern::available()) {
            $this->markTestSkipped('customfield_pattern with its public API is not installed.');
        }
        $config = ['preset' => 'cpf', 'storeformat' => 'raw'];

        $this->assertSame(get_string('errorcpf', 'customfield_pattern'), pattern::validate($config, '529.982.247-24'));
        $this->assertNull(pattern::validate($config, '529.982.247-25'));
        $this->assertSame('52998224725', pattern::normalise($config, '529.982.247-25'));
        $this->assertSame('529.982.247-25', pattern::format($config, '52998224725'));
        $this->assertSame('999.999.999-99', pattern::input_attributes($config)['data-customfield-pattern-mask']);
        $this->assertArrayHasKey('preset', pattern::config_errors(['preset' => 'nonsense']));

        $presets = array_column(pattern::presets(), null, 'value');
        $this->assertSame(['none', 'cpf', 'cnpj', 'cep', 'phone_br', 'custom'], array_keys($presets));
        $this->assertSame('999.999.999-99', $presets['cpf']['mask']);
        $this->assertSame('(99) 9999-9999|(99) 99999-9999', $presets['phone_br']['mask']);
        $this->assertSame('', $presets['custom']['mask']);
        $this->assertSame(get_string('presetcpf', 'customfield_pattern'), $presets['cpf']['label']);
    }

    /**
     * A value separated where the mask of a raw column has nothing is shown as stored, not as the number the mask reads in it.
     */
    public function test_a_value_the_mask_misreads_is_shown_as_stored(): void {
        if (!pattern::available()) {
            $this->markTestSkipped('customfield_pattern with its public API is not installed.');
        }
        $config = ['preset' => 'custom', 'mask' => '(99) 99999-9999', 'storeformat' => 'raw'];

        $this->assertSame('0(62) 4502-2464', pattern::format($config, '0(62) 4502-2464'));
        // Controls: the same digits with nothing between them, and separated where the mask separates them.
        $this->assertSame('(06) 24502-2464', pattern::format($config, '06245022464'));
        $this->assertSame('(62) 94502-2464', pattern::format($config, '62 94502-2464'));
        $this->assertSame('+55 (62) 94502-2464', pattern::format(['mask' => '+55 (99) 99999-9999'] + $config, '62945022464'));
    }

    /**
     * A masked text may differ from the value in its separators alone, and has to separate wherever the value does.
     *
     * Asked of the rule itself: a customfield_pattern that has the same rule answers first, and the bridge never needs its own.
     */
    public function test_a_mask_may_add_separators_and_nothing_else(): void {
        $keeps = new \ReflectionMethod(pattern::class, 'keeps_separators');
        $read = static fn(string $value, string $masked): bool => $keeps->invoke(null, $value, $masked);

        $this->assertTrue($read('62 94502-2464', '(62) 94502-2464'));
        $this->assertTrue($read('abc-1234', 'ABC-1234'), 'The case is left out');
        $this->assertTrue($read('62945022464', '+55 (62) 94502-2464'), 'Letters and digits alone fit any mask');
        // The value separates where the mask has nothing.
        $this->assertFalse($read('0(62) 4502-2464', '(06) 24502-2464'));
        // Separated in the same places, but with digits the value does not have, or with others.
        $this->assertFalse($read('12/34', '12/00 34'));
        $this->assertFalse($read('2026/0123', '2027/0123'));
    }

    /**
     * The bridge asks for the configuration version the engine writes.
     */
    public function test_config_version_matches(): void {
        if (!class_exists(pattern::API)) {
            $this->markTestSkipped('customfield_pattern with its public API is not installed.');
        }
        $this->assertSame(pattern::CONFIG_VERSION, \customfield_pattern\api::CONFIG_VERSION);
        $this->assertTrue(pattern::available());
    }
}
