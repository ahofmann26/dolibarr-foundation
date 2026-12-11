# Security review F07: the website forms must be refused without the anti-CSRF token of the session.
# Read only: the refused requests change nothing.

# Login without csrf_token: refused, the login form is displayed again with an error
GET {{base_url}}/login-register.php
HTTP 200

POST {{base_url}}/login-register.php
[FormParams]
action: login
back:
email: {{customer_email}}
passwd: {{customer_password}}
HTTP 200
[Asserts]
body contains "alert alert-danger"
body contains "id=\"login_form\""

# Login with a wrong csrf_token: refused too
POST {{base_url}}/login-register.php
[FormParams]
csrf_token: 0123456789abcdef
action: login
back:
email: {{customer_email}}
passwd: {{customer_password}}
HTTP 200
[Asserts]
body contains "alert alert-danger"

# The private pages are still not accessible (no session was opened)
GET {{base_url}}/account-information.php
HTTP 302
[Asserts]
header "Location" contains "login-register.php"
