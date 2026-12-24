# rewrite(): every stored value is kept, whatever it reads as now.
s~return self::format\(\$raw, \$new\) === self::format\(\$raw, \$stored\) \? \$new : \$stored;~return \$stored;~;
