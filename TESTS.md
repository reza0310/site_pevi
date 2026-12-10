```shell
curl -i -X POST 'http://localhost:44525/api/checkout.php' --json @- << EOF
{
    "shipping_given_name": "Kolte",
    "shipping_family_name": "Deuxcent",
    "shipping_civil_status": "M",
    "shipping_country": "FR",
    "shipping_state": null,
    "shipping_city": "Paris",
    "shipping_postal_code": "06969",
    "shipping_street": "42 rue du monde",
    "shipping_alternate_street": null,

    "billing_given_name": "Kolte",
    "billing_family_name": "Deuxcent",
    "billing_civil_status": "M",
    "billing_country": "FR",
    "billing_state": null,
    "billing_city": "Paris",
    "billing_postal_code": "06969",
    "billing_street": "42 rue du monde",
    "billing_alternate_street": null,

    "products": [
        { "id": 10, "quantity": 1, "unit_price": 1550 }
    ],

    "price_unit": "EUR",
    "price_amount": 1550,

    "email": "kolte.deuxcent@exemple.com",
    "phone": "06 11 22 33 44",

    "payment_method": "systempay"
}
EOF
```