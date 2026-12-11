# Login of the customer test account on the template website (login-register.php, with the anti-CSRF token csrf_token).

# Login page
GET {{base_url}}/login-register.php
HTTP 200
[Asserts]
body contains "name=\"passwd\""
body contains "name=\"action\" value=\"login\""

# Get the anti-CSRF token of the session (field csrf_token of the forms)
GET {{base_url}}/login-register.php
HTTP 200
[Captures]
csrf_token: xpath "string((//input[@name='csrf_token'])[1]/@value)"

# Success redirects to the account page (or to the payment page if back is set)
POST {{base_url}}/login-register.php
[FormParams]
csrf_token: {{csrf_token}}
action: login
back:
email: {{customer_email}}
passwd: {{customer_password}}
HTTP 302
[Asserts]
header "Location" matches "myaccount|payment"

# Private pages are now displayed (no login form)
GET {{base_url}}/account-information.php
HTTP 200
[Asserts]
body not contains "id=\"login_form\""

GET {{base_url}}/order-history.php
HTTP 200
[Asserts]
xpath "string(//title)" contains "Order History"
body not contains "id=\"login_form\""
