# Registration, error cases only.
# The success case is NOT tested: it creates a thirdparty and sends a welcome email
# (and may require a reCAPTCHA). Both cases below are refused before any creation.

# Get the anti-CSRF token of the session (field csrf_token of the forms)
GET {{base_url}}/login-register.php
HTTP 200
[Captures]
csrf_token: xpath "string((//input[@name='csrf_token'])[1]/@value)"

# Invalid email
POST {{base_url}}/login-register.php
[FormParams]
csrf_token: {{csrf_token}}
action: register
back:
firstname: Test
lastname: Test
email: not-an-email
passwd: Abcdef123456!
address: 1 test street
city: Paris
postalcode: 75001
country_id: 1
HTTP 200
[Asserts]
body contains "alert alert-danger"
body contains "Email address is not valid"

# Email already registered
POST {{base_url}}/login-register.php
[FormParams]
csrf_token: {{csrf_token}}
action: register
back:
firstname: Test
lastname: Test
email: {{customer_email}}
passwd: Abcdef123456!
address: 1 test street
city: Paris
postalcode: 75001
country_id: 1
HTTP 200
[Asserts]
body contains "alert alert-danger"
body contains "This email is already registered."
