# Preload the name of a code stored in an any-code column.
s/\(\$isstored && \$schema->may_show_name\(\$key, \$this->canread\)\)/\$isstored/;
