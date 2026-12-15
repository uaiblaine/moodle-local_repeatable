# The accordion row label is escaped by format_string() and again by the template.
s~plaintext::format\(\$schema->label\(\$key\), (\\core\\context\\system::instance\(\))\)~format_string(\$schema->label(\$key), true, ['context' => $1])~s;
