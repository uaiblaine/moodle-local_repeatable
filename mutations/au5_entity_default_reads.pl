# An entity that does not answer reads every dictionary.
s/(function can_read_domain\(string \$domain\): bool \{\n\s*return )false/$1true/;
