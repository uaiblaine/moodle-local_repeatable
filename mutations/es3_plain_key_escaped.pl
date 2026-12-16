# The plain list's column label is escaped by format_string() and again by the template.
s~plaintext::format\(\$schema->label\(\$key\), \$context\)~format_string(\$schema->label(\$key), true, ['context' => \$context])~s;
