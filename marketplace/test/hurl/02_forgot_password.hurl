# Forgot password, error cases only.
# The success case (valid account) is NOT tested: it changes the temporary password
# of the account and sends a real email.

# Get the anti-CSRF token of the session (field csrf_token of the forms)
GET {{base_url}}/login-register.php
HTTP 200
[Captures]
csrf_token: xpath "string((//input[@name='csrf_token'])[1]/@value)"

# Invalid email format
POST {{base_url}}/forgot-password.php
[FormParams]
csrf_token: {{csrf_token}}
action: resetpassword
email: not-an-email
HTTP 200
[Asserts]
body contains "alert alert-danger"

# Unknown email: same answer than for an existing account (security review F11, no user enumeration).
# No email is sent and nothing is changed.
POST {{base_url}}/forgot-password.php
[FormParams]
csrf_token: {{csrf_token}}
action: resetpassword
email: nobody-unknown@example.com
HTTP 200
[Asserts]
body not contains "alert alert-danger"
body contains "An email has been sent"

# Invalid reset token
GET {{base_url}}/forgot-password.php?token=invalidtoken
HTTP 200
[Asserts]
body contains "Wrong or expired token"
