import { Popup } from "/JS/popup.js";


const BASE_API_URL = window.location.origin + "/admin/products/api";


async function json_request(url, data = null) {
    let response;
    if (data === null) {
        response = await fetch(url, {
            method: "GET"
        });
    } else {
        response = await fetch(url, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
            },
            body: JSON.stringify({ username: "example" }),
        });
    }
    return response;
}


class ProductCard {
    constructor(product_id, elem) {
        this.product_id = product_id;

        this.delete_btn_elem = elem.getElementsByClassName("")[0];
        this.edit_price_btn_elem = elem.getElementsByClassName("")[0];
        this.edit_stock_btn_elem = elem.getElementsByClassName("")[0];
        this.edit_state_btn_elem = elem.getElementsByClassName("")[0];
    }

    async on_delete_product_clicked() {

    }

    async on_edit_price_clicked() {

    }

    async on_edit_stock_clicked() {

    }

    async on_edit_state_clicked() {

    }
}


class ProductsUI {
    constructor() {
        // Popups
        this.create_popup = new Popup(document.getElementById("product-create-popup"));
        this.delete_popup = new Popup(document.getElementById("product-delete-popup"));
        this.edit_price_popup = new Popup(document.getElementById("product-edit-price-popup"));
        this.edit_stock_popup = new Popup(document.getElementById("product-edit-stock-popup"));
        this.edit_state_popup = new Popup(document.getElementById("product-edit-state-popup"));

        // Elements
        this.subtotal_price_elem = document.getElementById('sous-total');
        this.shipping_price_elem = document.getElementById('port');
        this.total_price_elem = document.getElementById('total');

        // Keep track of products
        this.products = [];
    }

    async init() {
        const response = await json_request(BASE_API_URL + "/get_products.php");
        console.log(await response.json());
    }

    async on_create_product_clicked() {
        this.create_popup.show();
    }
}


(function () {
    let app = new ProductsUI();
    app.init();
}());
