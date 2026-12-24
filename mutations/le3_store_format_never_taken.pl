# values_to_keep(): every stored value is kept, whatever it reads as now.
s~if \(pattern::format\(\$config, pattern::normalise\(\$config, \$stored\)\) !== \$shown\)~if (true)~;
