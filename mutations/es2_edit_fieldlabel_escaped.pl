# The edit form's field label is escaped by format_string() and again by the template.
s~plaintext::format\(\$fieldname, \$context\)~format_string(\$fieldname, true, ['context' => \$context])~s;
