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

namespace local_repeatable\reportbuilder\local\entities;

use core_reportbuilder\local\entities\base;
use core_reportbuilder\local\filters\autocomplete;
use core_reportbuilder\local\filters\number;
use core_reportbuilder\local\filters\text;
use core_reportbuilder\local\helpers\database;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use lang_string;
use local_repeatable\local\bridge\dictionaries;
use local_repeatable\local\bridge\pattern;
use local_repeatable\local\plaintext;
use local_repeatable\local\schema;
use local_repeatable\local\sql;

/**
 * Report Builder entity exposing one repeatable field as one row per set.
 *
 * Engine side: the subclass is the adapter. It gives the projection table and the field id, the
 * field's schema ({@see self::get_schema()}), whether the current user may see the field
 * ({@see self::is_available()}) and which dictionaries they may read ({@see self::can_read_domain()}),
 * decided with the APIs that own them; this class applies those decisions to every column and filter.
 *
 * Every column of the field's schema yields columns and filters named after its key, so renaming
 * a column keeps saved reports working: a free column "<key>"; a dictionary column "<key>_name"
 * (the companion's label, with an autocomplete filter over the codes present) and "<key>_code";
 * a pattern column "<key>", shown as customfield_pattern formats it, filtered on the stored value.
 * {@see schema::report_identifiers()} names them. The owning datasource joins the projection
 * table per field so an owner with N sets yields N rows. The filter options are listed from the
 * projection table by field id; an adapter whose rows span several areas narrows them by overriding
 * {@see self::filter_options_scope()}.
 *
 * @package    local_repeatable
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class sets extends base {
    /** @var array Label as shown per "language\ndomain\ncode" key, filled by {@see self::resolve_label()}. */
    private static array $labelmemo = [];

    /** @var string The projection table, without prefix or braces. */
    private string $table;

    /** @var int The field this entity represents. */
    private int $fieldid;

    /**
     * Constructor.
     *
     * @param string $table The adapter's projection table, without prefix or braces.
     * @param int $fieldid The field this entity represents.
     */
    public function __construct(string $table, int $fieldid) {
        $this->table = $table;
        $this->fieldid = $fieldid;
    }

    /**
     * The field's column schema, as the adapter reads it.
     *
     * @return schema
     */
    abstract protected function get_schema(): schema;

    /**
     * Whether the current user may see this field in reports, as the API that owns it decides.
     *
     * @return bool
     */
    abstract protected function is_available(): bool;

    /**
     * Whether the current user may read a dictionary.
     *
     * Asked when a row is formatted or a filter's options are listed, never before: a report can be built once and
     * run for another user. Decides whether an any-code column shows the names of its codes
     * ({@see schema::may_show_name()}); an adapter that does not override it shows the codes.
     *
     * @param string $domain
     * @return bool
     */
    protected function can_read_domain(string $domain): bool {
        return false;
    }

    /**
     * Database tables used by this entity.
     *
     * @return string[]
     */
    protected function get_default_tables(): array {
        return [$this->table];
    }

    /**
     * The default title for this entity.
     *
     * @return lang_string
     */
    protected function get_default_entity_title(): lang_string {
        return new lang_string('entityrepeatableset', 'local_repeatable');
    }

    /**
     * Initialise the entity, registering its columns and filters, all available as the adapter decides.
     *
     * @return base
     */
    public function initialise(): base {
        $schema = $this->get_schema();
        $available = $this->is_available();

        foreach ($this->get_all_columns($schema) as $column) {
            $this->add_column($column->set_is_available($available));
        }

        foreach ($this->get_all_filters($schema) as $filter) {
            $this->add_filter($filter->set_is_available($available));
        }

        return $this;
    }

    /**
     * The text of a key's column and filter titles: its label, filtered, for {@see self::as_report_title()}.
     *
     * @param schema $schema
     * @param string $key
     * @return string
     */
    private function column_label(schema $schema, string $key): string {
        return self::as_report_title(plaintext::format($schema->label($key), \core\context\system::instance()));
    }

    /**
     * Reduce text to what reads the same wherever a column or filter title is shown.
     *
     * A title is plain text to its consumers, and there is no single escaped spelling that suits all of
     * them, so the few sequences that markup or template syntax gives a meaning to are replaced by
     * look-alikes. Ignorable characters go first, since removing them can join such a sequence.
     *
     * @param string $text Plain text, its tags gone ({@see plaintext::format()}).
     * @return string
     */
    private static function as_report_title(string $text): string {
        $text = preg_replace('/[\p{Cc}\x{FFFE}\x{FFFF}]/u', '', fix_utf8($text));
        $text = str_replace(['"', '<'], ["\u{201D}", "\u{FF1C}"], $text);
        return preg_replace(
            ['/&(?=#|[A-Za-z][A-Za-z0-9]*;|lt|gt|quot|amp|LT|GT|QUOT|AMP)/', '/\[(?=\[)/', '/\{(?=\{)/'],
            ["\u{FF06}", "\u{FF3B}", "\u{FF5B}"],
            $text
        );
    }

    /**
     * Build all columns for the schema's columns.
     *
     * @param schema $schema
     * @return column[]
     */
    protected function get_all_columns(schema $schema): array {
        global $DB;

        $tablealias = $this->get_table_alias($this->table);
        $domainmap = $schema->domain_map();
        $columns = [];

        $columns[] = (new column(
            schema::SETNUMBER_IDENTIFIER,
            new lang_string('setnumber', 'local_repeatable'),
            $this->get_entity_name()
        ))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_INTEGER)
            ->add_field("{$tablealias}.set_id")
            ->set_is_sortable(true);

        foreach ($schema->keys() as $index => $key) {
            $label = $this->column_label($schema, $key);
            $identifiers = $schema->report_identifiers($key);
            [$valuesql, $valueparams] = sql::column_value(
                $DB,
                "{$tablealias}.data",
                $schema,
                $key,
                database::generate_param_name(),
                database::generate_param_name()
            );

            if (!isset($identifiers['value'])) {
                $domain = $domainmap[$key] ?? '';

                $columns[] = (new column(
                    $identifiers['name'],
                    new lang_string('columnsubitemname', 'local_repeatable', $label),
                    $this->get_entity_name()
                ))
                    ->add_joins($this->get_joins())
                    ->set_type(column::TYPE_TEXT)
                    ->add_field($valuesql, 'val' . $index, $valueparams)
                    ->set_is_sortable(true)
                    ->add_callback(function (?string $value) use ($schema, $key, $domain): string {
                        return s($this->shows_names($schema, $key) ? self::resolve_label($domain, $value) : (string)$value);
                    });

                [$codesql, $codeparams] = sql::column_value(
                    $DB,
                    "{$tablealias}.data",
                    $schema,
                    $key,
                    database::generate_param_name(),
                    database::generate_param_name()
                );

                $columns[] = (new column(
                    $identifiers['code'],
                    new lang_string('columnsubitemcode', 'local_repeatable', $label),
                    $this->get_entity_name()
                ))
                    ->add_joins($this->get_joins())
                    ->set_type(column::TYPE_TEXT)
                    ->add_field($codesql, 'code' . $index, $codeparams)
                    ->set_is_sortable(true)
                    ->add_callback(static function (?string $value): string {
                        return s($value);
                    });
            } else if ($schema->pattern_config($key) !== null) {
                // A pattern value is shown as customfield_pattern formats it (as stored without it), then escaped.
                $patternconfig = $schema->pattern_config($key);
                $columns[] = (new column(
                    $identifiers['value'],
                    new lang_string('columnsubitem', 'local_repeatable', $label),
                    $this->get_entity_name()
                ))
                    ->add_joins($this->get_joins())
                    ->set_type(column::TYPE_TEXT)
                    ->add_field($valuesql, 'val' . $index, $valueparams)
                    ->set_is_sortable(true)
                    ->add_callback(static function (?string $value) use ($patternconfig): string {
                        return s(pattern::format($patternconfig, (string)$value));
                    });
            } else {
                $columns[] = (new column(
                    $identifiers['value'],
                    new lang_string('columnsubitem', 'local_repeatable', $label),
                    $this->get_entity_name()
                ))
                    ->add_joins($this->get_joins())
                    ->set_type(column::TYPE_TEXT)
                    ->add_field($valuesql, 'val' . $index, $valueparams)
                    ->set_is_sortable(true)
                    ->add_callback(static function (?string $value): string {
                        return s($value);
                    });
            }
        }

        return $columns;
    }

    /**
     * Whether the current user is shown the names of a dictionary column's codes.
     *
     * @param schema $schema
     * @param string $key Column key.
     * @return bool
     */
    private function shows_names(schema $schema, string $key): bool {
        return $schema->may_show_name($key, fn(string $domain): bool => $this->can_read_domain($domain));
    }

    /**
     * Build all filters for the schema's columns.
     *
     * @param schema $schema
     * @return filter[]
     */
    protected function get_all_filters(schema $schema): array {
        global $DB;

        $tablealias = $this->get_table_alias($this->table);
        $table = $this->table;
        $fieldid = $this->fieldid;
        $domainmap = $schema->domain_map();
        $filters = [];

        $filters[] = (new filter(
            number::class,
            schema::SETNUMBER_IDENTIFIER,
            new lang_string('setnumber', 'local_repeatable'),
            $this->get_entity_name(),
            "{$tablealias}.set_id"
        ))
            ->add_joins($this->get_joins());

        foreach ($schema->keys() as $key) {
            $label = $this->column_label($schema, $key);
            $identifiers = $schema->report_identifiers($key);
            [$valuesql, $valueparams] = sql::column_value(
                $DB,
                "{$tablealias}.data",
                $schema,
                $key,
                database::generate_param_name(),
                database::generate_param_name()
            );

            if (!isset($identifiers['value'])) {
                $domain = $domainmap[$key] ?? '';

                $filters[] = (new filter(
                    autocomplete::class,
                    $identifiers['name'],
                    new lang_string('columnsubitemname', 'local_repeatable', $label),
                    $this->get_entity_name(),
                    $valuesql,
                    $valueparams
                ))
                    ->add_joins($this->get_joins())
                    ->set_options_callback(function () use ($table, $fieldid, $schema, $key, $domain): array {
                        return $this->name_filter_options($table, $fieldid, $schema, $key, $domain);
                    });

                [$codesql, $codeparams] = sql::column_value(
                    $DB,
                    "{$tablealias}.data",
                    $schema,
                    $key,
                    database::generate_param_name(),
                    database::generate_param_name()
                );

                $filters[] = (new filter(
                    text::class,
                    $identifiers['code'],
                    new lang_string('columnsubitemcode', 'local_repeatable', $label),
                    $this->get_entity_name(),
                    $codesql,
                    $codeparams
                ))
                    ->add_joins($this->get_joins());
            } else {
                $filters[] = (new filter(
                    text::class,
                    $identifiers['value'],
                    new lang_string('columnsubitem', 'local_repeatable', $label),
                    $this->get_entity_name(),
                    $valuesql,
                    $valueparams
                ))
                    ->add_joins($this->get_joins());
            }
        }

        return $filters;
    }

    /**
     * Resolve a stored code to its reference label, falling back to the code.
     *
     * Memoised per language, domain and code for the request, misses included: the resolver caches only the
     * labels it finds, so an unresolved code would otherwise cost the same queries on every row. Whether the
     * user may be shown the label is the caller's to ask, outside the memo: cron runs the scheduled
     * reports of several users in one process.
     *
     * @param string $domain Reference domain shortname.
     * @param string|null $code Stored code value.
     * @return string Resolved label as plain text, or the raw code when unresolved.
     */
    protected static function resolve_label(string $domain, ?string $code): string {
        $code = trim((string)$code);
        if ($code === '') {
            return '';
        }

        // The newline cannot occur in a language code or a domain shortname, so the key has no ambiguity.
        $key = current_language() . "\n" . $domain . "\n" . $code;
        if (!array_key_exists($key, self::$labelmemo)) {
            self::$labelmemo[$key] = dictionaries::shown_label(static::lookup_label($domain, $code)) ?? $code;
        }

        return self::$labelmemo[$key];
    }

    /**
     * Forget the memoised labels (a test seeds a domain after an earlier lookup missed).
     */
    public static function reset_label_memo(): void {
        self::$labelmemo = [];
    }

    /**
     * Ask the companion dictionary plugin for the label of a code.
     *
     * @param string $domain Reference domain shortname.
     * @param string $code Non-empty stored code value.
     * @return string|null The label as stored, or null when the companion is absent, throws or has none.
     */
    protected static function lookup_label(string $domain, string $code): ?string {
        $label = static::lookup_labels($domain, [$code])[$code] ?? null;

        return is_string($label) ? $label : null;
    }

    /**
     * Ask the companion dictionary plugin for the labels of many codes, in one call.
     *
     * @param string $domain Reference domain shortname.
     * @param array $codes Non-empty stored code values.
     * @return array Code => label as stored; empty when the companion is absent or throws.
     */
    protected static function lookup_labels(string $domain, array $codes): array {
        if (!class_exists('\local_dictionaries\resolver')) {
            return [];
        }

        try {
            return \local_dictionaries\resolver::resolve_bulk($domain, $codes);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * An extra condition narrowing the projection rows the name-filter options are listed from.
     *
     * Report rows are narrowed by the owning datasource's joins, but the options are read from the
     * projection table on its own, by field id. An adapter whose projection rows span several areas
     * (a custom field shared across areas) overrides this so the options list only the codes of the
     * area the report reads. The default adds nothing.
     *
     * @param string $alias The alias the projection table has in the options query.
     * @return array{0: string, 1: array} SQL condition on the alias ('' for none) and its named
     *     parameters; names come from {@see database::generate_param_name()} and values are bound,
     *     never interpolated.
     */
    protected function filter_options_scope(string $alias): array {
        return ['', []];
    }

    /**
     * Build name-filter options from the codes present in the data, labelled via the resolver.
     *
     * The option keys are the stored codes (so filtering happens on the code), while the
     * displayed labels are the resolved names, falling back to the code when unresolved or when the
     * user may not be shown them.
     * Labels are escaped here: core's autocomplete element prints option text unescaped.
     *
     * @param string $table The projection table.
     * @param int $fieldid The field id.
     * @param schema $schema The field's schema.
     * @param string $key Column key whose codes are listed.
     * @param string $domain Reference domain shortname.
     * @return array<string, string> Map of code to display label.
     */
    protected function name_filter_options(string $table, int $fieldid, schema $schema, string $key, string $domain): array {
        global $DB;

        [$valuesql, $params] = sql::column_value(
            $DB,
            'fo.data',
            $schema,
            $key,
            database::generate_param_name(),
            database::generate_param_name()
        );
        $params['fieldid'] = $fieldid;

        [$scopesql, $scopeparams] = $this->filter_options_scope('fo');
        $scopesql = trim($scopesql) === '' ? '' : " AND ({$scopesql})";

        $codes = $DB->get_fieldset_sql(
            "SELECT DISTINCT {$valuesql}
               FROM {{$table}} fo
              WHERE fo.fieldid = :fieldid{$scopesql}",
            $params + $scopeparams
        );

        $cleancodes = [];
        foreach ($codes as $code) {
            $code = trim((string)$code);
            if ($code !== '') {
                $cleancodes[$code] = $code;
            }
        }

        if (empty($cleancodes)) {
            return [];
        }

        $labels = $this->shows_names($schema, $key) ? static::lookup_labels($domain, array_values($cleancodes)) : [];

        $options = [];
        foreach ($cleancodes as $code) {
            $options[$code] = s(dictionaries::shown_label($labels[$code] ?? null) ?? $code);
        }

        asort($options, SORT_NATURAL | SORT_FLAG_CASE);

        return $options;
    }
}
