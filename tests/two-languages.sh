#!/usr/bin/env bash
# two-languages.sh <site folder> <address>: what the buyer reads in each language of the store
set -u
here="$(cd "$(dirname "$0")" && pwd)"
cd "$1" || exit 1
mkdir -p wp-content/mu-plugins
cp "$here/two-languages-page.php" wp-content/mu-plugins/
out="$(wp eval-file "$here/two-languages.php" 2>&1)"
echo "$out"
case "$out" in *"ok   two languages"*) ;; *) echo "::error::$(echo "$out" | tail -3 | tr '\n' ' ')"; exit 1 ;; esac
failed=0
check() { # language, what the page must say
  got="$(curl -sL "$2/?lang=$1&ahwt_check=1")"
  if [ "$got" = "$3" ]; then echo "ok   $1: $got"; else echo "::error::$1: wanted $3, got ${got:0:300}"; failed=1; fi
}
check en "$2" 'en|Pay by wallet|Send the total from your phone.|01012345678|Mona Ali'
check ar "$2" 'ar|ادفع بالمحفظة|حوّل المبلغ من هاتفك.|01012345678|Mona Ali'
exit $failed
