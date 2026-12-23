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
