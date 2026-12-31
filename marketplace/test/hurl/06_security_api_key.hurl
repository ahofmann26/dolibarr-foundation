# Security review F10: the public API of the marketplace must refuse calls without a valid key,
# including an empty key (accepted when MARKETPLACE_PUBLIC_API_KEY is not set).
# Needs in vars.env: api_url (URL of the Dolibarr REST API, ex: https://backoffice.local/api/index.php)
# Read only: nothing is created.

GET {{api_url}}/marketplace/products?apikey=
HTTP 401

GET {{api_url}}/marketplace/products
HTTP 401

GET {{api_url}}/marketplace/categories?apikey=
HTTP 401
