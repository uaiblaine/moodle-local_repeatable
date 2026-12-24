# Keep the NUL characters of a value.
s/str_replace\("\\0", \x27\x27, \(string\)\$value\)/(string)\$value/;
