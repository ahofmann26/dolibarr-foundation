# Private pages (customer and vendor) redirect a visitor without session to the login page.

GET {{base_url}}/account-information.php
HTTP 302
[Asserts]
header "Location" contains "login-register.php"

GET {{base_url}}/myaccount.php
HTTP 302
[Asserts]
header "Location" contains "login-register.php"

GET {{base_url}}/order-history.php
HTTP 302
[Asserts]
header "Location" contains "login-register.php"

GET {{base_url}}/order-details.php
HTTP 302
[Asserts]
header "Location" contains "login-register.php"

# The payment page keeps a "back" parameter to come back after the login
GET {{base_url}}/payment.php
HTTP 302
[Asserts]
header "Location" contains "login-register.php"
header "Location" contains "back="

GET {{base_url}}/edit-module-product.php
HTTP 302
[Asserts]
header "Location" contains "login-register.php"

GET {{base_url}}/product-statistics.php
HTTP 302
[Asserts]
header "Location" contains "login-register.php"

GET {{base_url}}/manage-products.php
HTTP 302
[Asserts]
header "Location" contains "login-register.php"

# Edit form of an existing module
GET {{base_url}}/edit-module-product.php?id={{paid_product_id}}
HTTP 302
[Asserts]
header "Location" contains "login-register.php"

# Get the anti-CSRF token of the session (field csrf_token of the forms)
GET {{base_url}}/login-register.php
HTTP 200
[Captures]
csrf_token: xpath "string((//input[@name='csrf_token'])[1]/@value)"

# A visitor cannot submit the vendor form either (nothing is created)
POST {{base_url}}/edit-module-product.php
[MultipartFormData]
csrf_token: {{csrf_token}}
action: new-module
name_en: Hurl anonymous module
HTTP 302
[Asserts]
header "Location" contains "login-register.php"
