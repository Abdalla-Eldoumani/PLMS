#!/usr/bin/env bash
# Makes one normal booking and sends the requests the app should refuse.
# usage, with the app running and seeded: bash tests/requests.sh [http://localhost:8800]
app=${1:-http://localhost:8800}
dir=$(mktemp -d)
trap 'rm -rf "$dir"' EXIT
run=$RANDOM
failed=0

get() { curl -s -b "$dir/$1" -c "$dir/$1" "$app/$2"; }

post() {
    local who=$1 page=$2 fields=()
    shift 2
    for field in "$@"; do fields+=(--data-urlencode "$field"); done
    curl -si -H 'X-Requested-With: XMLHttpRequest' -b "$dir/$who" -c "$dir/$who" "${fields[@]}" "$app/$page"
}

token() { get "$1" "$2" | grep -oE 'csrf_token" value="[0-9a-f]+' | head -1 | cut -d'"' -f3; }

# the same, with the token the page's own form carries
submit() { post "$1" "$2" "csrf_token=$(token "$1" "$2")" "${@:3}"; }

check() {
    if grep -qE "$3" <<<"$2"; then echo "ok    $1"; else echo "FAIL  $1"; failed=1; fi
}

driver() {
    submit "$1" register.php "name=$1" "email=$1$run@example.com" "license_plate=$2" subscription_type=Daily \
        password=password1 confirm_password=password1 user_type=admin >/dev/null
    submit "$1" add-vehicle.php "license_plate=$2" vehicle_type=Sedan >/dev/null
}

vehicle() { get "$1" my-vehicles.php | grep -oE 'edit-vehicle.php\?id=[0-9]+' | head -1 | cut -d= -f2; }

no_token='Invalid (form submission|request)'
from='2035-05-01 10:00'
to='2035-05-01 12:00'

driver ann "A$run"
driver ben "B$run"
ann=$(vehicle ann)
ben=$(vehicle ben)
slot=$(post ann check-availability.php lot_id=1 vehicle_type=Compact "start_time=$from" "end_time=$to" |
    grep -oE '"slot_id":[0-9]+' | head -1 | cut -d: -f2)
booking="booking.php?slot_id=$slot&start_time=${from/ /%20}&end_time=${to/ /%20}"

check 'user_type=admin at sign-up still makes a driver' "$(curl -si -b "$dir/ann" "$app/admin/dashboard.php")" 'Location: ../login.php'

check 'a booking needs a token' "$(post ann "$booking" "vehicle_id=$ann")" "$no_token"
check 'a booking needs your own vehicle' "$(submit ann "$booking" "vehicle_id=$ben")" 'one of your vehicles'
check 'a booking has to end after it starts' \
    "$(curl -si -b "$dir/ann" "$app/booking.php?slot_id=$slot&start_time=${to/ /%20}&end_time=${from/ /%20}")" 'Location: find-parking.php'

check 'ann gets to the payment page' "$(submit ann "$booking" "vehicle_id=$ann")" 'Location: payment.php'
check 'ben gets there for the same slot and time' "$(submit ben "$booking" "vehicle_id=$ben")" 'Location: payment.php'
check 'a payment needs a token' "$(post ann payment.php payment_method=Cash)" "$no_token"
check 'ann pays' "$(submit ann payment.php payment_method=Cash)" 'Payment successful'
check 'ben is told the slot is gone' "$(submit ben payment.php payment_method=Cash)" 'no longer available'

id=$(get ann my-bookings.php | grep -oE 'booking-details.php\?id=[0-9]+' | head -1 | cut -d= -f2)
check 'two hours cost 5.00' "$(get ann "payment-receipt.php?booking_id=$id")" '\$5\.00'
check 'an extension needs a token' "$(post ann "extend-booking.php?id=$id" 'new_end_time=2035-05-01 12:59')" "$no_token"
submit ann "extend-booking.php?id=$id" 'new_end_time=2035-05-01 12:59' >/dev/null
check '59 more minutes cost another hour' "$(get ann payment-history.php)" '\$2\.50'

for page in register.php login.php forgot-password.php; do
    check "$page needs a token" "$(post visitor $page email=x@example.com)" "$no_token"
done
for page in add-vehicle.php "edit-vehicle.php?id=$ann" edit-profile.php my-vehicles.php my-bookings.php; do
    check "${page%\?*} needs a token" "$(post ann "$page" x=1)" "$no_token"
done
check 'an odd status filter is ignored' "$(get ann 'my-bookings.php?status=%5C')" '</html>'

get lotadmin login.php >/dev/null
before=$(grep PHPSESSID "$dir/lotadmin")
submit lotadmin login.php email=lotadmin@ucalgary.ca password=admin123 >/dev/null
check 'signing in changes the session id' "$([ "$before" != "$(grep PHPSESSID "$dir/lotadmin")" ] && echo changed)" changed
for page in admin/manage-lots.php admin/manage-slots.php admin/alerts.php; do
    check "$page needs a token" "$(post lotadmin $page action=resolve)" "$no_token"
done
check "a lot admin can't rename lot 5" \
    "$(submit lotadmin admin/manage-lots.php action=update_lot lot_id=5 name=Mine location=Mine)" "don't manage|don&#039;t manage"
check "a lot admin can't see its slots" "$(get lotadmin 'admin/manage-slots.php?lot_id=5')" 'All Slots in Lot A'
check 'a report date is only ever a date' \
    "$(get lotadmin 'admin/reports.php?report_type=x&start_date=%22%3E%3Cscript%3E' | grep -c '"><script>')" '^0$'

exit $failed
