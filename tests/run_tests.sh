#!/bin/bash
# Simple checks. Starts PHP's built-in server on port 8099 with a
# fresh SQLite database, then calls the API.
cd "$(dirname "$0")/.." || exit 1
rm -f database/7fc.sqlite
php -S 127.0.0.1:8099 >/tmp/7fc-server.log 2>&1 &
SERVER=$!
trap 'kill $SERVER 2>/dev/null; rm -f database/7fc.sqlite' EXIT
sleep 1
BASE=http://127.0.0.1:8099/api.php
PASS=0; FAIL=0
check() { if [ "$2" = "0" ]; then echo "PASS $1"; PASS=$((PASS+1));
    else echo "FAIL $1"; FAIL=$((FAIL+1)); fi; }
contains() { echo "$1" | grep -q "$2"; }
post() { curl -s -X POST "$BASE?action=$1" -H 'Content-Type: application/json' -d "$2"; }

MENU=$(curl -s "$BASE?action=menu")
contains "$MENU" 'Classic Crunch Burger'; check "menu JSON has dishes" $?
contains "$MENU" '"Borg El Arab":20'; check "menu JSON has zones" $?
SPECIAL=$(curl -s "$BASE?action=special")
contains "$SPECIAL" '<special>'; check "special is XML" $?
contains "$SPECIAL" 'Family Bucket'; check "special dish present" $?

# Delivery order with save-address: 2 x dish 1 (145) + fee 20 = 310.
ORDER=$(post order '{"name":"Omar Ahmed","phone":"01012345678","type":"delivery","label":"Home","area":"Borg El Arab","street":"Street 5","building":"3","floor":"2","save_address":true,"items":[{"id":1,"quantity":2}]}')
contains "$ORDER" '"total":310'; check "delivery total computed by server" $?
SAVED=$(curl -s "$BASE?action=addresses&phone=01012345678")
contains "$SAVED" 'Street 5'; check "saved address lookup by phone" $?
contains "$SAVED" '"label":"Home"'; check "saved address label kept" $?

BAD=$(post order '{"name":"Omar1","phone":"123","type":"pickup","items":[{"id":1,"quantity":1}]}')
contains "$BAD" '"ok":false'; check "bad name/phone rejected" $?
DINE=$(post order '{"name":"Mohamed Hany","phone":"01111900407","type":"dine_in","guests":3,"date":"2099-01-01","time":"19:30","items":[{"id":6,"quantity":1}]}')
contains "$DINE" '"table":"T03"'; check "dine-in smallest fitting table" $?
TRACK=$(curl -s "$BASE?action=track&id=1&phone=01012345678")
contains "$TRACK" '"status":"new"'; check "track with right phone" $?
WRONG=$(curl -s "$BASE?action=track&id=1&phone=01111900407")
contains "$WRONG" 'not found'; check "track with wrong phone hidden" $?
REVIEW=$(post reviews '{"name":"Test User","stars":5,"comment":"Great"}')
contains "$REVIEW" '"ok":true'; check "review added" $?

COOKIES=/tmp/7fc-cookies.txt; rm -f $COOKIES
LOGIN=$(curl -s -c $COOKIES -X POST "$BASE?action=login" \
    -H 'Content-Type: application/json' \
    -d '{"username":"admin","password":"7fc-admin-2026"}')
contains "$LOGIN" '"ok":true'; check "staff login" $?
DASH=$(curl -s -b $COOKIES "$BASE?action=dashboard")
contains "$DASH" '"orders_today":2'; check "dashboard stats orders today" $?
contains "$DASH" '"pending":2'; check "dashboard stats pending" $?
contains "$DASH" '"reservations"'; check "dashboard has reservations" $?
ADV=$(curl -s -b $COOKIES -X POST "$BASE?action=advance" \
    -H 'Content-Type: application/json' -d '{"order_id":1}')
contains "$ADV" '"status":"frying"'; check "kitchen advance stage" $?
ADD=$(curl -s -b $COOKIES -X POST "$BASE?action=dish" \
    -H 'Content-Type: application/json' \
    -d '{"name":"Test Dish","category":"Sides","price":99,"description":"d","story":"s","ingredients":"i"}')
contains "$ADD" '"ok":true'; check "staff adds a dish" $?
NEWID=$(echo "$ADD" | grep -o '"id":[0-9]*' | grep -o '[0-9]*')
DEL=$(curl -s -b $COOKIES -X POST "$BASE?action=dish_delete" \
    -H 'Content-Type: application/json' -d "{\"id\":$NEWID}")
contains "$DEL" '"ok":true'; check "staff deletes a dish" $?
MENU2=$(curl -s "$BASE?action=menu")
contains "$MENU2" 'Test Dish' && check "deleted dish hidden from menu" 1 \
    || check "deleted dish hidden from menu" 0
TABLE=$(curl -s -b $COOKIES -X POST "$BASE?action=table_status" \
    -H 'Content-Type: application/json' -d '{"id":8,"status":"available"}')
contains "$TABLE" '"ok":true'; check "staff toggles table status" $?
GUEST=$(curl -s "$BASE?action=dashboard")
contains "$GUEST" 'log in'; check "staff API needs login" $?

for f in $(find . -name '*.php' -not -path './docs/*'); do
    php -l "$f" >/dev/null || check "php -l $f" 1; done
check "php -l all files" 0
node --check js/app.js && node --check js/validation.js && node --check js/theme.js
check "node --check JS" $?
grep -q '01111900407' index.html; check "hotline in footer" $?
grep -q 'Project Docs' index.html && check "no docs button" 1 || check "no docs button" 0
grep -rqiw 'li''te' index.html css js includes api.php database README.md docs \
    && check "neutral wording" 1 || check "neutral wording" 0

echo "----------------------------------------"
echo "$PASS passed, $FAIL failed"
[ "$FAIL" = "0" ]
