<?php
// Repère les fonctions qui font au moins deux écritures directes sans ouvrir de transaction.
$writes = '/\$DB->(insert_record|insert_records|update_record|delete_records|delete_records_select|delete_records_list|set_field|set_field_select|execute)\s*\(/';
$tx = '/start_delegated_transaction|stage_run_entry_transition|dossier_operation|with_dossier_lock|self::locked|stage_placement_transaction/';
foreach (array_slice($argv, 1) as $root) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
    foreach ($it as $f) {
        $p = (string) $f;
        if (substr($p, -4) !== '.php' || preg_match('#/(thirdparty|tests|lang|backup|db)/#', $p)) continue;
        $src = file_get_contents($p);
        $tokens = token_get_all($src);
        // Découpe en fonctions (nom, corps) ; le reste = code de page.
        $n = count($tokens); $funcs = []; $pagecode = ''; $i = 0;
        while ($i < $n) {
            $t = $tokens[$i];
            if (is_array($t) && $t[0] === T_FUNCTION) {
                $j = $i + 1; $name = '{closure}'; $line = $t[2];
                while ($j < $n && $tokens[$j] !== '(' ) { if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) { $name = $tokens[$j][1]; } $j++; }
                while ($j < $n && $tokens[$j] !== '{' && $tokens[$j] !== ';') $j++;
                if ($j >= $n || $tokens[$j] === ';') { $i = $j + 1; continue; }
                $depth = 0; $body = '';
                for (; $j < $n; $j++) {
                    $s = is_array($tokens[$j]) ? $tokens[$j][1] : $tokens[$j];
                    if (is_array($tokens[$j]) && in_array($tokens[$j][0], [T_COMMENT, T_DOC_COMMENT])) continue;
                    $body .= $s;
                    if ($s === '{' || (is_array($tokens[$j]) && in_array($tokens[$j][0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES]))) $depth++;
                    if ($s === '}') { $depth--; if ($depth === 0) break; }
                }
                if ($name !== '{closure}') { $funcs[] = [$name, $line, $body]; } else { $pagecode .= $body; }
                $i = $j + 1; continue;
            }
            if (!(is_array($t) && in_array($t[0], [T_COMMENT, T_DOC_COMMENT]))) $pagecode .= is_array($t) ? $t[1] : $t;
            $i++;
        }
        $funcs[] = ['(page)', 1, $pagecode];
        foreach ($funcs as [$name, $line, $body]) {
            $c = preg_match_all($writes, $body, $m);
            if ($c >= 2 && !preg_match($tx, $body)) {
                echo $p . ":$line $name : $c écritures (" . implode(',', array_unique($m[1])) . ")\n";
            }
        }
    }
}
