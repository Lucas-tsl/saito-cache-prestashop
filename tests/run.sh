#!/usr/bin/env bash
# Tests de comportement de Saito Cache (sans PrestaShop).
# Chaque ligne : description | page attendue | scénario.
# La "page attendue" est la génération renvoyée : l'ancienne si servie depuis le cache.
set -u
cd "$(dirname "$0")"
export SAITOCACHE_TEST_DIR="${TMPDIR:-/tmp}/saitocache-tests-$$"
rm -rf "$SAITOCACHE_TEST_DIR" && mkdir -p "$SAITOCACHE_TEST_DIR"
trap 'rm -rf "$SAITOCACHE_TEST_DIR"' EXIT

pass=0; fail=0
conf() { echo "$1" > "$SAITOCACHE_TEST_DIR/conf.json"; }
noconf() { rm -f "$SAITOCACHE_TEST_DIR/conf.json"; }
check() {
  local got
  got=$(php harness.php "$3" 2>&1)
  if [ "$got" = "$2" ]; then pass=$((pass+1)); printf "  ok   %s\n" "$1"
  else fail=$((fail+1)); printf "  FAIL %s (attendu %s, obtenu %s)\n" "$1" "$2" "$got"; fi
}
C='"controller":"category"'
P='"controller":"product"'

echo "Mise en cache"
check "1re visite : page calculée"                 A "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"A\"}"
check "2e visite : servie depuis le cache"         A "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\"}"
check "panier existant mais vide : cache"          A "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\",\"cart\":9,\"cartqty\":0}"
check "page 2 : 1re visite"                        A "{\"uri\":\"/11-cat.html?page=2\",$C,\"gen\":\"A\"}"
check "page 2 : clé distincte, servie"             A "{\"uri\":\"/11-cat.html?page=2\",$C,\"gen\":\"B\"}"

echo "Jamais de cache pour"
check "client connecté"                            B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\",\"customer\":5}"
check "panier avec produits"                       B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\",\"cart\":9,\"cartqty\":2}"
check "filtre à facettes (?q=)"                    B "{\"uri\":\"/11-cat.html?q=Prix-EUR-10-20\",$C,\"gen\":\"B\"}"
check "requête POST"                               B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\",\"method\":\"POST\"}"
check "requête AJAX"                               B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\",\"xhr\":1}"
check "contrôleur non autorisé (panier)"           B "{\"uri\":\"/cart\",\"controller\":\"cart\",\"gen\":\"B\"}"
check "profilage PrestaShop actif"                 B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\",\"profiling\":1}"
check "employé connecté au back-office"            B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\",\"employee\":3}"

echo "Paramètres publicitaires"
check "utm/gclid : page en cache servie"           A "{\"uri\":\"/11-cat.html?utm_source=fb&gclid=x\",$C,\"gen\":\"B\"}"
check "utm sur page absente : calculée"            C "{\"uri\":\"/12-cat.html?utm_source=fb\",$C,\"gen\":\"C\"}"
check "...mais pas enregistrée"                    D "{\"uri\":\"/12-cat.html\",$C,\"gen\":\"D\"}"
check "...enregistrée sans utm"                    D "{\"uri\":\"/12-cat.html\",$C,\"gen\":\"E\"}"

echo "Variantes"
check "mobile : clé séparée"                       B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\",\"device\":4}"
check "mobile : 2e visite servie"                  B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"C\",\"device\":4}"

echo "Pages non enregistrées"
check "réponse 404"                                A "{\"uri\":\"/x.html\",$P,\"gen\":\"A\",\"code\":404}"
check "...pas en cache"                            B "{\"uri\":\"/x.html\",$P,\"gen\":\"B\"}"
check "page avec message d'erreur"                 A "{\"uri\":\"/y.html\",$P,\"gen\":\"A\",\"errors\":[\"x\"]}"
check "...pas en cache"                            B "{\"uri\":\"/y.html\",$P,\"gen\":\"B\"}"
check "contrôleur différent à l'exécution"         A "{\"uri\":\"/z.html\",$P,\"ran\":\"pagenotfound\",\"gen\":\"A\"}"
check "...pas en cache"                            B "{\"uri\":\"/z.html\",$P,\"gen\":\"B\"}"

echo "Modes"
conf '{"PS_SHOP_ENABLE":0}'
check "boutique en maintenance"                    B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\"}"
conf '{"SAITOCACHE_MODE":1}'
check "mode test sans cookie"                      B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\"}"
check "mode test, mauvais cookie"                  B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\",\"testcookie\":\"nope\"}"
check "mode test, bon cookie"                      A "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\",\"testcookie\":\"S3cr3tS3cr3tS3cr3tS3cr3t\"}"
check "mode test, employé qui teste : cache"       A "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\",\"testcookie\":\"S3cr3tS3cr3tS3cr3tS3cr3t\",\"employee\":3}"
check "mode test, employé, 1re visite enregistrée" A "{\"uri\":\"/13-cat.html\",$C,\"gen\":\"A\",\"testcookie\":\"S3cr3tS3cr3tS3cr3tS3cr3t\",\"employee\":3}"
check "...puis servie"                             A "{\"uri\":\"/13-cat.html\",$C,\"gen\":\"B\",\"testcookie\":\"S3cr3tS3cr3tS3cr3tS3cr3t\",\"employee\":3}"
conf '{"SAITOCACHE_MODE":0}'
check "mode désactivé"                             B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\"}"
noconf

echo "Durée de vie"
conf '{"SAITOCACHE_TTL":1}'
find "$SAITOCACHE_TEST_DIR/cache" -name '*.html' -exec touch -d '2 minutes ago' {} +
check "page expirée : recalculée"                  B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"B\"}"
check "...nouvelle version servie"                 B "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"C\"}"
noconf

echo "Vidage"
check "produit modifié pendant la requête"         A "{\"uri\":\"/w.html\",$P,\"gen\":\"A\",\"purgeBeforeOutput\":1}"
check "...page non enregistrée"                    B "{\"uri\":\"/w.html\",$P,\"gen\":\"B\"}"
check "...et tout le cache vidé"                   Z "{\"uri\":\"/11-cat.html\",$C,\"gen\":\"Z\"}"

leftover=$(find "$SAITOCACHE_TEST_DIR" -name '*.tmp' | wc -l)
if [ "$leftover" -ne 0 ]; then fail=$((fail+1)); echo "  FAIL fichiers temporaires restants : $leftover"; fi

echo
echo "$pass réussis, $fail échoués"
echo
php install.php || fail=$((fail+1))
[ "$fail" -eq 0 ]
