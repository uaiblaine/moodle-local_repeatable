# Drop the second id of the link buttons' rule: (1,3,0) loses to core's dark underline of #region-main, (1,8,1).
s/^#page-wrapper #page \.local-repeatable-set \.btn-link\[data-action="removeset"\],/#page .local-repeatable-set .btn-link[data-action="removeset"],/m;
