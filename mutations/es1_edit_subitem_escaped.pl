# The edit form's column heading is escaped by format_string() and again by the template.
s~plaintext::format\((\$schema->label\(\$column\['key'\]\)), \$context\)~format_string($1, true, ['context' => \$context])~s;
