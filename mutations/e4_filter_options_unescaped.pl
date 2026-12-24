# The name filter options use the raw label (core prints option labels unescaped).
s~s\((dictionaries::shown_label\(\$labels\[\$code\] \?\? null\) \?\? \$code)\)~($1)~s;
