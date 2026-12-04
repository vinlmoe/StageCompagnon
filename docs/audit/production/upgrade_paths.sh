#!/bin/bash
# Mises à niveau rejouées sur PostgreSQL : pour chaque commit d'origine, les deux modules sont
# installés dans leur version d'alors sur un Moodle nu, peuplés par le jeu de démonstration quand
# le commit le fournit, puis mis à niveau vers la version courante. Le schéma obtenu est comparé à
# celui d'une installation neuve de la version courante (colonnes et index).
#
# Usage : upgrade_paths.sh <dépôt> <moodle nu> <base modèle> <dossier de données modèle> <dossier de sortie> <commit>...
# Le Moodle nu a un config.php dont dbname vaut la base modèle et dataroot le dossier modèle ; la
# base « neuf » est produite par l'origine spéciale HEAD.
set -u
REPO=$1; MOODLE=$2; BASE=$3; DATA=$4; OUT=$5; shift 5
PSQL="psql -h 127.0.0.1 -U postgres -q"
PHP="php -d max_input_vars=5000 -d memory_limit=2G"
mkdir -p "$OUT"

schema() { # Colonnes (type, défaut, nullité) et index (unicité, colonnes) des tables des modules.
    # L'ordre des colonnes, le nom des index et les commentaires de table sont ignorés : une mise à
    # niveau ajoute les colonnes en fin de table et Moodle numérote les index dans l'ordre de création.
    $PSQL -At -d "$1" -c "
        select 'col', table_name, column_name, data_type, coalesce(character_maximum_length::text, numeric_precision::text, ''),
               coalesce(numeric_scale::text, ''), is_nullable, coalesce(column_default, '')
          from information_schema.columns
         where table_schema = 'public' and table_name like 'mdl\_stage%'
           and not (column_name = 'id' and column_default like 'nextval%')
        union all
        select 'idx', tablename, regexp_replace(indexdef, '^CREATE (UNIQUE )?INDEX \\S+ ', '\\1'), '', '', '', '', ''
          from pg_indexes where schemaname = 'public' and tablename like 'mdl\_stage%'
         order by 1, 2, 3"
}
deploy() { # Dépose les modules du commit $1 dans le Moodle.
    rm -rf "$MOODLE/mod/stage" "$MOODLE/mod/stagesynthesis" "$MOODLE/demo"
    mkdir -p "$MOODLE/demo"
    git -C "$REPO" archive "$1" mod | tar -C "$MOODLE" -xf -
    git -C "$REPO" archive "$1" docs/guides/captures 2>/dev/null | tar -C "$MOODLE/demo" -xf - 2>/dev/null
}

for origin in "$@"; do
    db="upg_$origin"; db=${db,,}
    $PSQL -c "drop database if exists $db" -c "create database $db template $BASE"
    rm -rf "$DATA-$db"; cp -r "$DATA" "$DATA-$db"
    sed -i "s#^\$CFG->dbname .*#\$CFG->dbname    = '$db';#; s#^\$CFG->dataroot .*#\$CFG->dataroot  = '$DATA-$db';#" "$MOODLE/config.php"
    log="$OUT/$origin.log"; : > "$log"

    deploy "$origin"
    version=$(grep -oE 'version *= *[0-9]+' "$MOODLE/mod/stage/version.php" | grep -oE '[0-9]+')
    $PHP "$MOODLE/admin/cli/upgrade.php" --non-interactive >> "$log" 2>&1 || { echo "$origin ($version) : installation en échec"; continue; }
    demo="sans données"
    if [ "$origin" != HEAD ] && [ -f "$MOODLE/demo/docs/guides/captures/demo_data.php" ]; then
        if $PHP "$MOODLE/demo/docs/guides/captures/demo_data.php" "$MOODLE/config.php" >> "$log" 2>&1; then
            demo="$($PSQL -At -d $db -c 'select count(*) from mdl_stage_entry') stages"
        else
            demo="jeu de démonstration en échec"
        fi
    fi
    before=$($PSQL -At -d $db -c 'select count(*) from mdl_stage_entry')

    if [ "$origin" = HEAD ]; then
        schema "$db" > "$OUT/schema-neuf.txt"
        echo "HEAD ($version) : installation neuve, $(wc -l < "$OUT/schema-neuf.txt") lignes de schéma"
        continue
    fi
    deploy HEAD
    if ! $PHP "$MOODLE/admin/cli/upgrade.php" --non-interactive >> "$log" 2>&1; then
        echo "$origin ($version, $demo) : MISE À NIVEAU EN ÉCHEC, voir $log"; continue
    fi
    after=$($PSQL -At -d $db -c 'select count(*) from mdl_stage_entry')
    schema "$db" > "$OUT/schema-$origin.txt"
    if diff -q "$OUT/schema-neuf.txt" "$OUT/schema-$origin.txt" > /dev/null; then verdict="schéma identique"; else
        verdict="SCHÉMA DIFFÉRENT ($(diff "$OUT/schema-neuf.txt" "$OUT/schema-$origin.txt" | grep -c '^[<>]') lignes)"; fi
    final=$($PSQL -At -d $db -c "select value from mdl_config_plugins where plugin='mod_stage' and name='version'")
    echo "$origin ($version, $demo) -> $final : $verdict ; stages $before -> $after"
done
