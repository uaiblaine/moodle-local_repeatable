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

namespace local_repeatable\form;

use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * What the client modules promise that only a browser shows, read from their source: Behat scenarios of the adapters hold the
 * behaviour, and these keep the line that gives it, in the source and in the built file sites run.
 *
 * @package    local_repeatable
 * @category   test
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversNothing]
final class client_modules_test extends \basic_testcase {
    /**
     * A file of the plugin or of core.
     *
     * @param string $path From the plugin's root, or from public/ with a leading slash.
     * @return string
     */
    private function read(string $path): string {
        global $CFG;
        $root = str_starts_with($path, '/') ? $CFG->dirroot : dirname(__DIR__, 2) . '/';
        $text = (string) file_get_contents($root . $path);
        $this->assertNotSame('', $text, $path);
        return $text;
    }

    /**
     * The widget writes its sets on the browser's submit and on the event core's dialogue form raises before it reads the form.
     */
    public function test_the_widget_writes_before_either_kind_of_submit(): void {
        // The premise: the dialogue raises that event, then reads the form.
        $modal = $this->read('/lib/form/amd/src/modalform.js');
        $submit = substr($modal, (int) strpos($modal, 'async submitFormAjax()'));
        $this->assertLessThan(strpos($submit, 'form.serialize()'), strpos($submit, 'this.validateElements()'));
        $validate = substr($modal, (int) strpos($modal, '    validateElements() {'), 200);
        $this->assertStringContainsString('notifyFormSubmittedByJavascript(this.getFormNode())', $validate);

        $source = $this->read('amd/src/repeatable.js');
        $this->assertStringContainsString("form.addEventListener('submit', write);", $source);
        $this->assertStringContainsString('form.addEventListener(formEventTypes.formSubmittedByJavascript, write);', $source);
        $this->assertStringContainsString('.formSubmittedByJavascript', $this->read('amd/build/repeatable.min.js'));
    }

    /**
     * The column editor takes the name of the textarea it hides, whose label core gives an id.
     */
    public function test_the_column_editor_is_named_by_the_forms_label(): void {
        $this->assertStringContainsString("setAttribute('aria-labelledby', label.id)", $this->read('amd/src/columneditor.js'));
        $this->assertStringContainsString('aria-labelledby', $this->read('amd/build/columneditor.min.js'));
        $label = $this->read('/lib/form/templates/element-template.mustache');
        $this->assertStringContainsString('<label id="{{element.id}}_label"', $label);
    }
}
