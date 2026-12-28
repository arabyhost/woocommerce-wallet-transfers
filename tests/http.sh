#!/usr/bin/env bash
# Uploads a receipt the way a buyer's browser does, and tries to read it without permission.
set -euo pipefail
cd "$1"; url=$2; jar=$(mktemp); out=$(mktemp)
id=$(wp eval 'update_option("woocommerce_currency","EGP"); update_option("woocommerce_ahwt_wallet_settings",["enabled"=>"yes","title"=>"Vodafone Cash or InstaPay","description"=>"Transfer, then upload.","vodafone"=>"01012345678","instapay"=>"shop@instapay"]); $o=wc_create_order(); $f=new WC_Order_Item_Fee(); $f->set_name("Shirt"); $f->set_total(1250); $o->add_item($f); $o->set_payment_method("ahwt_wallet"); $o->calculate_totals(false); $o->save(); $o->update_status("on-hold"); echo $o->get_id();')
page=$(wp eval "echo wc_get_order($id)->get_checkout_order_received_url();")
curl -sL -c "$jar" -b "$jar" "$page" -o "$out"
grep -q 'class="ahwt"' "$out" || { echo "FAIL the box is not on the order page"; exit 1; }
field(){ grep -oE "name=\"$1\" value=\"[^\"]*\"" "$out" | head -1 | sed -E 's/.*value="([^"]*)"/\1/'; }
key=$(field ahwt_key); nonce=$(field ahwt_nonce)
php -r '$i=imagecreatetruecolor(80,80); imagepng($i,"/tmp/receipt.png");'
send(){ curl -s -o /dev/null -w '%{http_code} %{redirect_url}' -c "$jar" -b "$jar" -F "ahwt_order=$id" -F "ahwt_key=$1" -F "ahwt_nonce=$2" -F "ahwt_file=@/tmp/receipt.png;type=image/png" "$page"; }
r=$(send wrong "$nonce"); [[ $r == 404* ]] && echo "ok   a wrong order key is refused" || { echo "FAIL wrong key: $r"; exit 1; }
r=$(send "$key" bad); [[ $r == 302*ahwt=expired* ]] && echo "ok   a wrong nonce is refused" || { echo "FAIL wrong nonce: $r"; exit 1; }
r=$(send "$key" "$nonce"); [[ $r == 302*ahwt=sent* ]] && echo "ok   the buyer's upload is taken" || { echo "FAIL upload: $r"; exit 1; }
file=$(wp eval "echo AHWT_Receipts::of(wc_get_order($id))[0]['file'];")
r=$(curl -s -o "$out" -w '%{http_code}' "$url/wp-admin/admin-post.php?action=ahwt_receipt&order=$id&file=$file")
file -b --mime-type "$out" | grep -q image/ && { echo "FAIL a visitor read the picture"; exit 1; } || echo "ok   a visitor cannot open the picture ($r)"
r=$(curl -s -o /dev/null -w '%{http_code}' "$url/wp-admin/admin-post.php?action=ahwt_decide&order=$id&what=accept")
[ "$(wp eval "echo wc_get_order($id)->get_status();")" = on-hold ] && echo "ok   a visitor cannot approve ($r)" || { echo "FAIL a visitor approved"; exit 1; }
folder=$(wp eval 'echo basename(AHWT_Receipts::folder());')
r=$(curl -s -o "$out" -w '%{http_code}' "$url/wp-content/uploads/$folder/$file")   # this server reads no .htaccess, as nginx does not
[[ $r == 200 ]] || { echo "FAIL the test could not fetch the file itself: $r"; exit 1; }
file -b --mime-type "$out" | grep -q image/ && { echo "FAIL the file shows the picture"; exit 1; } || echo "ok   the file by its own address is unreadable"
pass=$(openssl rand -hex 12); wp user update shop --user_pass="$pass" --skip-email > /dev/null; admin=$(mktemp)
curl -s -o /dev/null -c "$admin" -b "wordpress_test_cookie=WP%20Cookie%20check" --data-urlencode log=shop --data-urlencode "pwd=$pass" -d testcookie=1 "$url/wp-login.php"
link=$(curl -sL -b "$admin" "$(wp eval "echo wc_get_order($id)->get_edit_order_url();")" | grep -oE 'https?://[^"]*ahwt_receipt[^"]*' | head -1 | sed 's/&amp;/\&/g; s/&#038;/\&/g')
curl -s -b "$admin" -o "$out" "$link"
cmp -s "$out" /tmp/receipt.png && echo "ok   the shop sees the picture on the order" || { echo "FAIL the shop cannot read it"; exit 1; }
