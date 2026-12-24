# for_storage(): a value stored in one column counts as stored in every pattern column.
s~isset\(\$stored\[\$key\]\[trim\(\$value\)\]\)~isset(array_merge([], ...array_values(\$stored))[trim(\$value)])~;
