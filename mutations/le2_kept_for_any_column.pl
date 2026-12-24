# values_to_keep(): a value stored in one column is kept in every pattern column.
s~\$keep\[\$key\]\[trim\(\$value\)\] \?\?~array_merge([], ...array_values(\$keep))[trim(\$value)] ??~;
