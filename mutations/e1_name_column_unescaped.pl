# The resolved-name column returns the label raw.
s~return s\((\$this->shows_names\(\$schema, \$key\) \? self::resolve_label\(\$domain, \$value\) : \(string\)\$value)\);~return $1;~s;
