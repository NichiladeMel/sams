NIC="198533344556"
PW="MaliniPass123"

curl -s -c /tmp/jar.txt -X POST localhost:8080/api/auth/login -H 'Content-Type: application/json' \
  -d '{"nic":"BOARD_NIC","password":"BOARD_PW","loginType":"official"}' > /dev/null

# curl -s -c /tmp/jar.txt -X POST localhost:8080/api/auth/login -H 'Content-Type: application/json' \
#  -d '{"nic":"198533344556","password":"MaliniPass123","loginType":"official"}'

norm(){ grep -v -i "^date:" | tr -d '\r'; }
post(){ curl -s -i -X POST localhost:8080/api/auth/$1 -H 'Content-Type: application/json' ${3:+-b $3} -d "$2" | norm; }
cmp(){ a=$(post $1 "$3" $5); b=$(post $2 "$4" $5); [ "$a" == "$b" ] && echo "SAME :: $6" || { echo "DIFF :: $6"; diff <(echo "$a") <(echo "$b"); }; }
J=/tmp/jar.txt

cmp update-profile update-profile-v2 '{"name":"X"}' '{"name":"X"}' "" "profile: no cookie"
cmp update-profile update-profile-v2 '{"name":"","phone":"1"}' '{"name":"","phone":"1"}' $J "profile: validation"
cmp update-profile update-profile-v2 '{"name":"N","email":"bad"}' '{"name":"N","email":"bad"}' $J "profile: bad email"
cmp update-profile update-profile-v2 '{"name":"Test Name","email":"t@example.lk","phone":"0771234567"}' '{"name":"Test Name","email":"t@example.lk","phone":"0771234567"}' $J "profile: success"

cmp change-password change-password-v2 '{"currentPassword":"a","newPassword":"b"}' '{"currentPassword":"a","newPassword":"b"}' "" "password: no cookie"
cmp change-password change-password-v2 '{}' '{}' $J "password: missing"
cmp change-password change-password-v2 '{"currentPassword":"BOARD_PW","newPassword":"short"}' '{"currentPassword":"BOARD_PW","newPassword":"short"}' $J "password: weak"
cmp change-password change-password-v2 '{"currentPassword":"nope","newPassword":"Newpass123"}' '{"currentPassword":"nope","newPassword":"Newpass123"}' $J "password: wrong current"
cmp change-password change-password-v2 '{"currentPassword":"BOARD_PW","newPassword":"Newpass123"}' '{"currentPassword":"Newpass123","newPassword":"BOARD_PW"}' $J "password: success (then reversed)"