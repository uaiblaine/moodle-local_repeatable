# An adapter that hands over no decision reads every dictionary.
s/(\$canread \?\?= static fn\(string \$domain\): bool => )false/$1true/;
