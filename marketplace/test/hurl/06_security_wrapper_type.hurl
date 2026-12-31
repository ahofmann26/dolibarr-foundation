# Security review F03: the public file wrapper must not use the Content-Type given into the URL.
# With type=text/html&attachment=0 a file uploaded by a vendor (image, package) must not be
# rendered as an HTML page on the domain of the store (stored XSS).
# Read only: nothing is created.

# Get the public hash of an image of a module
GET {{base_url}}/product.php?id={{cart_product_id_1}}
HTTP 200
[Captures]
hashp: body regex /wrapper\.php\?hashp=([A-Za-z0-9]+)/

# Ask the wrapper to serve it inline as HTML
GET {{base_url}}/wrapper.php?hashp={{hashp}}&type=text/html&attachment=0
HTTP 200
[Asserts]
header "Content-Type" not contains "text/html"
header "X-Content-Type-Options" == "nosniff"
