# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## Unreleased

### Security

- An any-code dictionary column no longer names a code to a viewer who may not read the dictionary: anybody may store a
  guessed code there, and reading its name back told them what a restricted dictionary holds. Such a viewer sees the
  code on a profile, in a summary, in a report's name column and its filter, and the edit form is not handed the name. A
  codes-only column still shows its names to everybody who sees the value. `schema::may_show_name()` is the one rule;
  `output\sets_renderer` takes the viewer's right to read a dictionary as a last argument and
  `reportbuilder\local\entities\sets` asks `can_read_domain()`. An adapter that gives neither shows codes. No
  database changes (version `2026100506`).
- A NUL character typed as a JSON escape (`\u0000`) is dropped from every value. PostgreSQL refuses it when it reads a
  report's rows, so one such value made every report on the field fail. The adapters' daily task rewrites the rows
  already stored with one.

### Fixed

- Saving a form no longer turns a pattern value nobody touched into another one after the column's mask was changed: a
  phone stored as `0(62) 4502-2464` became `(06) 24502-2464` under `(99) 99999-9999`, with no error. A stored value takes
  the column's present mask and "Store as" when that moves none of its separators and adds no letter or digit to it; any
  other one stays as it is stored, and a column that stores raw shows it that way too. `validator::for_storage()` knows
  the stored values from the payload the adapter gives the validator, so an adapter that gives none still rewrites them:
  `customfield_repeatable` up to its version `2026100503` is one, and course settings, cohorts, custom reports, questions
  and its other areas are not covered until it gives the stored payload. No database changes (version `2026100507`).
- The edit widget hands over its sets in a form shown in a dialogue (a custom report's details): core's dialogue sends
  the form without a submit event the widget heard, and what was typed was lost in silence.
- Dictionary names are filtered like every other name, in the viewer's language: a name with multilang tags showed the
  tags on profiles, in reports and in summaries.
- Column editor: a column keeps the one it depends on when that one's name or key is changed; the dependency was lost and
  the form refused. A moved column keeps the keyboard focus when it reaches the first or the last place. The editor is
  named by the form's own label, and a click on that label goes to it.
- Edit widget: removing a set moves the focus to the next set's remove button (or the previous one's, or "Add new set"),
  and each remove button says which set it removes ("Remove set 2").
- Edit widget: on a screen narrower than 768px the table stacks, one labelled input under the other, instead of running
  past its border.
- The "Synchronised at" line of the profile accordion has the contrast its size needs, in light and dark mode.
- Column labels, field names and dictionary names are plain text on a site that has switched off "Remove HTML tags
  from all activity names" (`formatstringstriptags`), where `format_string()` returns HTML even with escaping off and
  "R&D" was drawn as "R&amp;D". They are formatted by the new `local\plaintext` helper, held by a test that scans the
  plugin. Nothing changes with the setting on. No database changes (version `2026100505`).
- Column and filter titles in Report Builder carry a column label as plain text: HTML tags are left out, and the few
  characters that markup or template syntax gives a meaning to are shown as look-alikes (a straight double quote as a
  typographic one, for example). Stored labels are unchanged. No database changes (version `2026100504`).

### Added

- `form\widget::render()` takes whether the field is required and marks its name, as it marks the required columns.
- `bridge\dictionaries::can_read()`, the companion's reading decision for the current user, and `shown_label()`.

### Changed

- The string `removeset` gives way to `removesetnumbered`.
- The edit widget's remove (trash) button no longer underlines on hover or keyboard focus, and core's dark mode no
  longer underlines it at rest, in a page or a dialogue; it keeps its red ink (version `2026100502`).
- Release zips and GitHub downloads now carry `lang/pt_br`, with every other language in the
  repository: many sites install straight from GitHub. The package for the Moodle plugins
  directory stays English-only and is built apart.

## [v5.3-r2] - 2026-10-23

Moodle 5.3 branch (`MOODLE_503_STABLE`): version `2026100501`, release `v5.3-r2`.
The plugins directory submission guidelines, applied as on the rest of the fleet.

### Fixed

- `lang/en` is in sentence case: `setcolumn` is "Set" and `actioncolumn` "Action" (Portuguese
  "Conjunto" and "Ação"). The edit widget still shows both header cells in capitals, through the
  new `local-repeatable-head-caps` class (`text-transform: uppercase`); the column-name headers do
  not get it and keep the case the administrator gave them.
- The README no longer calls `customfield_repeatable` planned: it names both plugins that depend on
  the engine, with links.

### Added

- `LICENSE`, a copy of `COPYING.txt` (GPL v3): the plugins directory looks for a licence file in the
  package.
- `tests/marketplace_readiness_test.php`, the fleet's file-reading check of the directory rules
  (licence files, English-only package, data-only lang files, README names, setting names, scoped
  CSS, boilerplate, privacy cover of stamped core rows), and a widget test of the header cells.
- README sections "Settings", "Capabilities", "Data stored" (the engine stores nothing; the adapters
  own, export and delete the values and the projection rows) and "Translations".
- Mutation gates `MK1`-`MK4` for the release package and the header cells.

### Changed

- `lang/pt_br` leaves the release package (`export-ignore`): the plugins directory accepts English
  strings only, and the Brazilian Portuguese translation reaches sites through AMOS. It stays
  maintained in this repository.

## [v5.3-r1] - 2026-10-14

Moodle 5.3 branch (`MOODLE_503_STABLE`): version `2026100500`, release `v5.3-r1`,
`MATURITY_STABLE`, `$plugin->supported = [503, 503]`, CI against core `MOODLE_503_STABLE`.

First release on the one-branch-per-Moodle-version layout and the first `MATURITY_STABLE` one:
`MOODLE_405_STABLE` (`v4.5-r1`), `MOODLE_501_STABLE` (`v5.1-r1`), `MOODLE_502_STABLE` (`v5.2-r1`,
also `main`) and `MOODLE_503_STABLE` (`v5.3-r1`). Each branch numbers itself in its Moodle version's
namespace (4.5 `20241007XX`, 5.1 `20251006XX`, 5.2 `20260420XX`, 5.3 `20261005XX`), declares
`$plugin->supported` for that version only, and runs CI against its own core branch with the full
PHP x database matrix, installing `local_dictionaries` from its matching branch and
`customfield_pattern` (Moodle 5.1 and later) from its one branch, `main`. The code is the same on
every branch. `main` keeps its development number, `2026042004`, which the adapters already
require; the other branches start at counter 00.

### Changed

- `reportbuilder\local\entities\sets`: the name-filter options are built by an instance method and
  read an overridable `filter_options_scope()` (default: no extra condition, same options as
  before), so an adapter whose projection rows span several areas lists only its own area's codes.

### Added

- The engine's library half, moved from `profilefield_repeatable` (stage B1 of that plugin's
  `docs/engine-extraction-design.md`) with only namespace, component and class renames:
  - `local\schema`: the version 2 column schema (parse, `validate()`, keys, report identifiers,
    accessors, legacy-label aliases).
  - `local\payload`: the caps, `normalise()`, `column_value()` and `encode()` of a stored payload.
  - `local\sql`: the cross-database JSON readers used by Report Builder, and `quote_identifier()`.
  - `local\bridge\dictionaries` and `local\bridge\pattern`: the soft dependencies on
    `local_dictionaries` and `customfield_pattern`, each guarded by `class_exists()`.
  - `local\stored_values::keys_in_use()`, now over the raw payloads its caller reads.
  - `privacy\set_exporter`: one stored payload as a privacy export writes it.
- The field's validator, moved from `profilefield_repeatable` (stage B2) with only namespace,
  component and class renames: `local\validator` (raw limits, required columns, dictionary codes
  with the restricted-dictionary rules, pattern values, and the stored/edited shapes of pattern
  values). The adapter passes the stored payload, a "may read this domain" closure and whether the
  companions count as present; the engine decides nothing from a profile-field API.
- Privacy `null_provider`: the engine stores no personal data.
- The test generator (`schema_json()`), the PHPUnit tests and the mutation gates of the moved code,
  validator included (`validator_test`, `validator_dictionary_test`, `validator_pattern_test`).
- The field's user interface, moved from `profilefield_repeatable` (stage C1) with only namespace,
  component, template, CSS class prefix and file-location renames:
  - `form\widget`: the edit table, the columns its AMD module reads and the labels of the codes a
    payload holds (labels of an unreadable domain only for the stored codes).
  - `form\column_editor`: the attributes, shapes and validation of a field definition's schema
    textarea.
  - `output\sets_renderer`: one stored payload as an accordion or a plain list. It compares a set
    with its projection row through the projector's `canonical_set()` (moved in stage C3).
  - The templates `edit_form`, `display_accordion` and `display_plain`, and `styles.css`, with every
    `profilefield-repeatable-*` class renamed `local-repeatable-*`.
  - The strings they print (`actioncolumn`, `addnewset`, `newcode`, `removeset`,
    `searchplaceholder`, `setcolumn`, `synchronisedat`), copied unchanged in English and Portuguese.
  - Their tests (`widget_test`, `column_editor_test`, `sets_renderer_test`, written against the
    engine classes from the field's form-level tests), `bootstrap_compat_test`, and the gates
    ES1-ES5, X1, D1, K1, B10, B11, B18, PT5, PT12 and PT13.
- The field's JavaScript, moved from `profilefield_repeatable` (stage C2) with only component,
  module path and CSS class prefix renames: `local_repeatable/repeatable` (the edit widget),
  `local_repeatable/markup`, `local_repeatable/dictionary_transport` (the only module that imports
  `local_dictionaries`, loaded by the widget only for a searched column),
  `local_repeatable/columneditor` (it enhances `textarea[data-region="local-repeatable-schema"]`)
  and `local_repeatable/displayaccordion`, built in `amd/build`. The strings they read (the column
  editor's and the dictionary search's) are copied unchanged in English and Portuguese.
- The field's projection writer and Report Builder entity, moved from `profilefield_repeatable`
  (stage C3) with only namespace and component renames:
  - `local\projection\store` (an adapter's projection table and owner column),
    `local\projection\source` (what an adapter provides: its canonical records, schema and projection
    rows) and `local\projection\projector` (`sync()`, `is_current()`, `canonical_set()`,
    `reproject_field()`, `write_stale()`, `reproject_record()`, and the row upsert: PostgreSQL
    `ON CONFLICT` on the unique (dataid, set_id) index, select-then-write elsewhere).
  - `reportbuilder\local\entities\sets`: the abstract entity of one field as one row per set; the
    adapter's subclass gives the projection table, the field id, the schema and the availability.
  - The strings the entity prints (`columnsubitem`, `columnsubitemcode`, `columnsubitemname`,
    `entityrepeatableset`, `setnumber`), copied unchanged in English and Portuguese.
  - Their tests: `projection_test` (the field's projector tests plus the engine side of its
    `reproject_sets_test`) and `sync_test`, on a temporary projection table with the shape of
    `{profilefield_repeatable_data}` and an in-memory test source (`tests/fixtures/projection_source.php`);
    `sets_test`, on the entity's column and filter objects. Gates J1-J3, J6-J9, E1-E6, R1 and PT6.
