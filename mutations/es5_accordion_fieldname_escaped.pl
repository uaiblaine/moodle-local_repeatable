# The accordion's aria-label field name is escaped by format_string() and again by the template.
s~plaintext::format\(\$this->fieldname, (\\core\\context\\system::instance\(\))\)~format_string(\$this->fieldname, true, ['context' => $1])~s;
