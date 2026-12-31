# Security review F01: a paid module must not be downloadable by a visitor that only knows
# the order ref (r), the account id (u) and the product id (p). The download must require the
# session of the buyer.
# Needs in vars.env: paid_order_ref, paid_order_account_id, paid_order_product_id
# (a paid order of the customer test account that contains paid_order_product_id).
# Read only: nothing is created.

# Visitor without session: no file is returned
GET {{base_url}}/_service_download.php?t=paied&r={{paid_order_ref}}&p={{paid_order_product_id}}&u={{paid_order_account_id}}
HTTP *
[Asserts]
status != 200
header "Content-Disposition" not exists
