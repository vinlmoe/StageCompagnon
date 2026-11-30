#!/bin/sh
# Remet le site de test e2e à l'état sauvegardé (base + moodledata), puis relance le serveur web.
# Usage : sh reset.sh [branch|main]   (défaut : branch)
#   main   : e2e-main.dump + e2e-main-data.tgz (modules de la branche main)
#   branch : e2e-branch.dump + e2e-branch-data.tgz (versions corrigées, 2026112900)
set -e
STATE=${1:-branch}
case "$STATE" in main|branch) ;; *) echo "État inconnu : $STATE (main ou branch)" >&2; exit 2;; esac
# Répertoire du site de test : variable E2E_MT (voir README.md).
MT=${E2E_MT:?Définir E2E_MT, répertoire du site de test (voir README.md)}
M=$MT/moodle-e2e
export PGPASSWORD=moodle
# Arrêt du serveur web intégré.
pkill -f "php .*-S localhost:8080" 2>/dev/null || true
sleep 1
# Sessions en base fermées, puis restauration.
psql -q -U moodle -h localhost -d postgres -c "SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname='mt_e2e' AND pid<>pg_backend_pid();" >/dev/null
pg_restore -U moodle -h localhost --clean --if-exists -d mt_e2e $MT/e2e-$STATE.dump
rm -rf $MT/data-e2e
tar xzf $MT/e2e-$STATE-data.tgz -C $MT
chmod -R a+rwX $MT/data-e2e
cd $M
php admin/cli/purge_caches.php
nohup php -d max_input_vars=5000 -d memory_limit=1G -S localhost:8080 > ../e2e-web.log 2>&1 &
for i in $(seq 1 30); do
  if curl -s -o /dev/null http://localhost:8080/login/index.php; then echo "RESET_OK ($STATE)"; exit 0; fi
  sleep 1
done
echo "Serveur web injoignable" >&2; exit 1
