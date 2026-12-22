import { Popup, PopupManager } from "/JS/popup.js";

const BASE_API_URL = window.location.origin + "/admin/products/api";

const STATE_LABELS = {
    "active": "Actif",
    "out-of-stock": "Rupture",
    "discontinued": "Arrêté",
};

const PRICE_FORMATTER = new Intl.NumberFormat("fr-FR", {
    style: "currency",
    currency: "EUR",
});

async function json_request(url, data = null) {
    if (data === null) {
        return fetch(url, { method: "GET" });
    }
    return fetch(url, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify(data),
    });
}

async function reply_get_error_message(r) {
    if (!r.ok) {
        try {
            const data = await r.json();
            if (data && Object.prototype.hasOwnProperty.call(data, "error")) {
                return data.error?.message ?? "Erreur serveur inconnue.";
            }
        } catch {
            // Corps non-JSON : on renvoie le statut HTTP
        }
        return `Erreur HTTP (${r.status}) : ${r.statusText}`;
    }

    try {
        const data = await r.json();
        if (data && Object.prototype.hasOwnProperty.call(data, "error")) {
            return data.error?.message ?? "Erreur retournée par l'API.";
        }
    } catch (e) {
        if (e instanceof SyntaxError || e instanceof TypeError) {
            return "La réponse du serveur contient un JSON invalide.";
        }
        throw e;
    }

    return null;
}

class ToastManager {
    constructor(container_elem) {
        this.container = container_elem;
    }

    show(message, type = "success", duration = 4000) {
        if (!this.container) return;

        const toast = document.createElement("div");
        toast.className = `toast toast-${type}`;
        toast.setAttribute("role", type === "error" ? "alert" : "status");

        const text = document.createElement("span");
        text.className = "toast-message";
        text.textContent = message;

        const closeBtn = document.createElement("button");
        closeBtn.type = "button";
        closeBtn.className = "toast-close";
        closeBtn.setAttribute("aria-label", "Fermer la notification");
        closeBtn.innerHTML = "&times;";
        closeBtn.addEventListener("click", () => this.dismiss(toast));

        toast.appendChild(text);
        toast.appendChild(closeBtn);
        this.container.appendChild(toast);

        // Déclenche la transition d'entrée
        requestAnimationFrame(() => toast.classList.add("is-visible"));

        if (duration > 0) {
            setTimeout(() => this.dismiss(toast), duration);
        }
    }

    success(message, duration = 4000) {
        this.show(message, "success", duration);
    }

    error(message, duration = 6000) {
        this.show(message, "error", duration);
    }

    dismiss(toast) {
        if (!toast || toast.dataset.dismissed === "true") return;
        toast.dataset.dismissed = "true";
        toast.classList.remove("is-visible");
        setTimeout(() => toast.remove(), 250);
    }
}

class ProductCard {
    constructor(products_ui, product, elem) {
        this.products_ui = products_ui;
        this.product = product;
        this.product_id = product.id;

        this.title_elem = elem.querySelector(".product-title");
        this.state_elem = elem.querySelector(".product-state");
        this.stock_elem = elem.querySelector(".product-stock");
        this.price_elem = elem.querySelector(".product-price");

        this.delete_btn_elem = elem.querySelector(".product-delete-btn");
        this.edit_price_btn_elem = elem.querySelector(".product-edit-price-btn");
        this.edit_stock_btn_elem = elem.querySelector(".product-edit-stock-btn");
        this.edit_state_btn_elem = elem.querySelector(".product-edit-state-btn");

        this.render();
        this.bind_events();
    }

    render() {
        const state = this.product.state ?? "active";
        this.title_elem.textContent = this.product.id;
        this.state_elem.dataset.state = state;
        this.state_elem.textContent = STATE_LABELS[state] ?? state;
        this.stock_elem.textContent = this.product.stock ?? 0;
        this.price_elem.textContent = PRICE_FORMATTER.format(Number(this.product.price_amount ?? 0) / 100);
        // TODO: Support other currencies
    }

    bind_events() {
        this.delete_btn_elem.addEventListener("click", () => this.on_delete_clicked());
        this.edit_price_btn_elem.addEventListener("click", () => this.on_edit_price_clicked());
        this.edit_stock_btn_elem.addEventListener("click", () => this.on_edit_stock_clicked());
        this.edit_state_btn_elem.addEventListener("click", () => this.on_edit_state_clicked());
    }

    on_delete_clicked() {
        this.products_ui.delete_popup.open_for(this.product);
    }

    on_edit_price_clicked() {
        this.products_ui.edit_price_popup.open_for(this.product);
    }

    on_edit_stock_clicked() {
        this.products_ui.edit_stock_popup.open_for(this.product);
    }

    on_edit_state_clicked() {
        this.products_ui.edit_state_popup.open_for(this.product);
    }
}

class BaseProductPopup extends Popup {
    constructor(root_elem, products_ui) {
        super(root_elem);
        this.products_ui = products_ui;
        this.product = null;
        this.form_elem = this.get_root().querySelector("form");

        const cancelBtn = this.get_root().querySelector(".popup-cancel-btn");
        if (cancelBtn) {
            cancelBtn.addEventListener("click", () => this.hide());
        }

        if (this.form_elem) {
            this.form_elem.addEventListener("submit", (e) => {
                e.preventDefault();
                this.on_confirm();
            });
        }
    }

    set_product_name(product) {
        const nameElem = this.get_root().querySelector(".popup-product-name");
        if (nameElem) {
            nameElem.textContent = product.title ?? product.name ?? product.id;
        }
    }
}

class ProductCreatePopup extends BaseProductPopup {
    open() {
        this.form_elem.reset();
        this.show();
    }

    async on_confirm() {
        const formData = new FormData(this.form_elem);
        const payload = {
            id: formData.get("id").trim(),
            title: formData.get("title").trim(),
            price: Number(formData.get("price")) * 100,
            stock: Number(formData.get("stock")),
            state: formData.get("state"),
        };

        try {
            const r = await json_request(BASE_API_URL + "/create.php", payload);
            const err = await reply_get_error_message(r);
            if (err !== null) {
                this.products_ui.toast.error(err);
                return;
            }
            this.hide();
            this.products_ui.toast.success("Produit ajouté avec succès.");
            await this.products_ui.reload_products();
        } catch (e) {
            this.products_ui.toast.error(`Erreur réseau : ${e.message}`);
        }
    }
}

class ProductDeletePopup extends BaseProductPopup {
    open_for(product) {
        this.product = product;
        this.set_product_name(product);
        this.show();
    }

    async on_confirm() {
        if (!this.product) return;

        try {
            const r = await json_request(BASE_API_URL + "/delete.php", {
                id: this.product.id,
            });
            const err = await reply_get_error_message(r);
            if (err !== null) {
                this.products_ui.toast.error(err);
                return;
            }
            this.hide();
            this.products_ui.toast.success("Produit supprimé avec succès.");
            await this.products_ui.reload_products();
        } catch (e) {
            this.products_ui.toast.error(`Erreur réseau : ${e.message}`);
        }
    }
}

class ProductEditPricePopup extends BaseProductPopup {
    open_for(product) {
        this.product = product;
        this.set_product_name(product);
        this.form_elem.querySelector("input[name='price']").value = product.price;
        this.show();
    }

    async on_confirm() {
        if (!this.product) return;
        const price = Number(new FormData(this.form_elem).get("price"));

        try {
            const r = await json_request(BASE_API_URL + "/edit_price.php", {
                id: this.product.id,
                price: price * 100,
            });
            const err = await reply_get_error_message(r);
            if (err !== null) {
                this.products_ui.toast.error(err);
                return;
            }
            //this.product.price = price;
            //this.products_ui.render_products();
            this.hide();
            this.products_ui.toast.success("Prix mis à jour avec succès.");
            await this.products_ui.reload_products();
        } catch (e) {
            this.products_ui.toast.error(`Erreur réseau : ${e.message}`);
        }
    }
}

class ProductEditStatePopup extends BaseProductPopup {
    open_for(product) {
        this.product = product;
        this.set_product_name(product);
        this.form_elem.querySelector("select[name='state']").value = product.state ?? "active";
        this.show();
    }

    async on_confirm() {
        if (!this.product) return;
        const state = new FormData(this.form_elem).get("state");

        try {
            const r = await json_request(BASE_API_URL + "/edit_state.php", {
                id: this.product.id,
                state: state,
            });
            const err = await reply_get_error_message(r);
            if (err !== null) {
                this.products_ui.toast.error(err);
                return;
            }
            //this.product.state = state;
            //this.products_ui.render_products();
            this.hide();
            this.products_ui.toast.success("État mis à jour avec succès.");
            await this.products_ui.reload_products();
        } catch (e) {
            this.products_ui.toast.error(`Erreur réseau : ${e.message}`);
        }
    }
}

class ProductEditStockPopup extends BaseProductPopup {
    open_for(product) {
        this.product = product;
        this.set_product_name(product);
        const currentStockElem = this.get_root().querySelector(".popup-current-stock");
        if (currentStockElem) {
            currentStockElem.textContent = product.stock ?? 0;
        }
        this.form_elem.querySelector("input[name='delta']").value = 0;
        this.show();
    }

    async on_confirm() {
        if (!this.product) return;
        const delta = Number(new FormData(this.form_elem).get("delta"));

        try {
            const r = await json_request(BASE_API_URL + "/edit_stock.php", {
                id: this.product.id,
                delta: delta,
            });
            const err = await reply_get_error_message(r);
            if (err !== null) {
                this.products_ui.toast.error(err);
                return;
            }
            //this.product.stock = Math.max(0, Number(this.product.stock ?? 0) + delta);
            //this.products_ui.render_products();
            this.hide();
            this.products_ui.toast.success("Stock mis à jour avec succès.");
            await this.products_ui.reload_products();
        } catch (e) {
            this.products_ui.toast.error(`Erreur réseau : ${e.message}`);
        }
    }
}

class ProductsUI {
    constructor() {
        // Notifications
        this.toast = new ToastManager(document.getElementById("toast-container"));

        // Popup manager & popups
        this.popup_manager = new PopupManager();
        this.create_popup = this.popup_manager.register(
            new ProductCreatePopup(document.getElementById("product-create-popup"), this)
        );
        this.delete_popup = this.popup_manager.register(
            new ProductDeletePopup(document.getElementById("product-delete-popup"), this)
        );
        this.edit_stock_popup = this.popup_manager.register(
            new ProductEditStockPopup(document.getElementById("product-edit-stock-popup"), this)
        );
        this.edit_price_popup = this.popup_manager.register(
            new ProductEditPricePopup(document.getElementById("product-edit-price-popup"), this)
        );
        this.edit_state_popup = this.popup_manager.register(
            new ProductEditStatePopup(document.getElementById("product-edit-state-popup"), this)
        );

        // Éléments DOM
        this.card_template = document.getElementById("product-card-template");
        this.cards_container = document.getElementById("product-cards");
        this.empty_msg_elem = document.getElementById("products-empty-msg");
        this.create_btn_elem = document.getElementById("product-create-btn");

        // Filtres
        this.filter_search_elem = document.getElementById("filter-search");
        this.filter_state_elem = document.getElementById("filter-state");
        this.filter_sort_elem = document.getElementById("filter-sort");

        // Données
        this.products = [];
        this.cards = [];
    }

    async init() {
        this.create_btn_elem.addEventListener("click", () => this.on_create_product_clicked());
        this.filter_search_elem.addEventListener("input", () => this.render_products());
        this.filter_state_elem.addEventListener("change", () => this.render_products());
        this.filter_sort_elem.addEventListener("change", () => this.render_products());

        await this.load_products();
    }

    async load_products() {
        try {
            const response = await json_request(BASE_API_URL + "/get_all.php");
            if (!response.ok) {
                this.toast.error(`Impossible de charger les produits (HTTP ${response.status}).`);
                return;
            }
            const data = await response.json();
            if (data && Object.prototype.hasOwnProperty.call(data, "error")) {
                this.toast.error(data.error?.message ?? "Erreur lors du chargement des produits.");
                return;
            }
            this.products = Array.isArray(data) ? data : (data.products ?? []);
            this.render_products();
        } catch (e) {
            this.toast.error(`Erreur lors du chargement des produits : ${e.message}`);
        }
    }

    async reload_products() {
        await this.load_products();
    }

    get_filtered_products() {
        const query = this.filter_search_elem.value.trim().toLowerCase();
        const stateFilter = this.filter_state_elem.value;
        const sortBy = this.filter_sort_elem.value;

        const filtered = this.products.filter((p) => {
            const title = (p.title ?? p.name ?? "").toLowerCase();
            const id = String(p.id ?? "").toLowerCase();
            const matchesSearch = !query || title.includes(query) || id.includes(query);
            const matchesState = stateFilter === "all" || p.state === stateFilter;
            return matchesSearch && matchesState;
        });

        filtered.sort((a, b) => {
            const titleA = a.title ?? a.name ?? String(a.id ?? "");
            const titleB = b.title ?? b.name ?? String(b.id ?? "");
            switch (sortBy) {
                case "title-desc": return titleB.localeCompare(titleA, "fr");
                case "price-asc": return Number(a.price) - Number(b.price);
                case "price-desc": return Number(b.price) - Number(a.price);
                case "stock-asc": return Number(a.stock) - Number(b.stock);
                case "stock-desc": return Number(b.stock) - Number(a.stock);
                default: return titleA.localeCompare(titleB, "fr");
            }
        });

        return filtered;
    }

    render_products() {
        const visible_products = this.get_filtered_products();
        this.cards_container.innerHTML = "";
        this.cards = [];

        this.empty_msg_elem.hidden = visible_products.length > 0;

        for (const product of visible_products) {
            const fragment = this.card_template.content.cloneNode(true);
            const cardElem = fragment.querySelector(".product-card");
            const card = new ProductCard(this, product, cardElem);
            this.cards.push(card);
            this.cards_container.appendChild(cardElem);
        }
    }

    on_create_product_clicked() {
        this.create_popup.open();
    }
}

(function () {
    const app = new ProductsUI();
    app.init();
}());
