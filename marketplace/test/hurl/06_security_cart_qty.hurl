# Security regression of the cart (see F12): the cart endpoint must refuse negative quantities
# and products that are not modules of the marketplace. Session only, nothing is created on the server.

# Negative quantity: the product is not added
POST {{base_url}}/_service_page_ajax.php
[FormParams]
product_id: {{cart_product_id_1}}
product_quantity: -3
product_thumb: test.png
HTTP 200
[Asserts]
body not contains "\"items\""

# Unknown product: not added
POST {{base_url}}/_service_page_ajax.php
[FormParams]
product_id: 999999999
product_quantity: 1
product_thumb: test.png
HTTP 200
[Asserts]
body not contains "\"items\""

# The cart is still empty
POST {{base_url}}/_service_page_ajax.php
[FormParams]
load_cart: 1
HTTP 200
[Asserts]
body contains "cart_block_no_products"

# The thumbnail is not reflected without escaping into the popup (F12, XSS)
POST {{base_url}}/_service_page_ajax.php
[FormParams]
product_id: {{cart_product_id_1}}
product_quantity: 1
product_thumb: x" onerror="alert(1)
HTTP 200
[Asserts]
jsonpath "$.popup_product_html" not contains "onerror=\"alert(1)"
