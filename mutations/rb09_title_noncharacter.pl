# A noncharacter stays between the parts of a sequence.
s~\\x\{FFFE\}\\x\{FFFF\}~~s; s~fix_utf8\(strip_tags\(\$text\)\)~strip_tags(\$text)~s;
