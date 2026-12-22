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
            body: JSON.stringify(data),
        });
    }
    return response;
}


async function reply_get_error_message(r) {
    try {
        const data = await r.json();
        if (data.hasOwnProperty("error")) {
            const error = data["error"];
            return error["message"];
        }
    } catch (e) {
        if (e instanceof TypeError) {
            if (r.status >= 300 || r.status < 200) {
                return `HTTP Error (${r.status}): ${r.statusText}`;
            } else {
                return "Reply contains an incorrect JSON body";
            }
        } else {
            throw e;
        }
    }

    return null;
}


class ProductCard {
    constructor(products_ui, product_id, elem) {
        this.products_ui = products_ui;
        this.product_id = product_id;

        this.delete_btn_elem = elem.getElementsByClassName("")[0];
        this.edit_price_btn_elem = elem.getElementsByClassName("")[0];
        this.edit_stock_btn_elem = elem.getElementsByClassName("")[0];
        this.edit_state_btn_elem = elem.getElementsByClassName("")[0];

        // TODO: Add listeners
    }

    async on_delete_clicked() {
        this.products_ui.delete_popup.show();
    }

    async on_edit_price_clicked() {
        this.products_ui.edit_price_popup.show();
    }

    async on_edit_stock_clicked() {
        this.products_ui.edit_stock_popup.show();
    }

    async on_edit_state_clicked() {
        this.products_ui.edit_state_popup.show();
    }
}


class ProductDeletePopup extends Popup {
    constructor(root_elem) {
        super(root_elem);
        this.get_root().getElementById("product-delete-confirm-btn").addEventListener("click", () => this.on_confirm());
    }

    async on_confirm() {
        const r = await json_request(BASE_API_URL + "/remove_product.php", {
            "id": ...,
        });
        const err = await reply_get_error_message(e);
        if (err !== null) {
            // TODO
        }
    }
}


class ProductAddPopup extends Popup {
    constructor(root_elem) {
        super(root_elem);
        this.get_root().getElementById("product-add-confirm-btn").addEventListener("click", () => this.on_confirm());
        // TODO: Add other listeners
    }

    async on_confirm() {
        const r = await json_request(BASE_API_URL + "/add_product.php", {
            "id": ...,
            "price": ...,
            "stock": ...,
        });
        // TODO
    }
}


class ProductEditStockPopup extends Popup {
    constructor(root_elem) {
        super(root_elem);
        this.get_root().getElementById("product-edit-stock-confirm-btn").addEventListener("click", () => this.on_confirm());
    }

    async on_confirm() {
        const r = await json_request(BASE_API_URL + "/remove_product.php", {
            "id": ...,
            "delta": ...,
        });
        const err = await reply_get_error_message(e);
        if (err !== null) {
            // TODO
        }
    }
}


// TODO: Add other popup classes


class ProductsUI {
    constructor() {
        // Popups
        this.create_popup = new ProductCreatePopup(document.getElementById("product-create-popup"));
        this.delete_popup = new ProductDeletePopup(document.getElementById("product-delete-popup"));
        this.edit_stock_popup = new ProductEditStockPopup(document.getElementById("product-edit-stock-popup"));
        this.edit_price_popup = new ProductEditPricePopup(document.getElementById("product-edit-price-popup"));
        this.edit_state_popup = new ProductEditStatePopup(document.getElementById("product-edit-state-popup"));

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
