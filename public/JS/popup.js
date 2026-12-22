export class Popup {
    constructor(element, manager = null) {
        this.popup_elem = element;
        this.manager = manager;
        this.scroll_elem = document.body;
        this.container_elem = document.getElementById("popups-container");
        this.backdrop_elem = document.getElementById("popups-backdrop");

        if (this.backdrop_elem) {
            this.backdrop_elem.style.zIndex = 98;
        }
        if (this.popup_elem) {
            this.popup_elem.style.zIndex = 99;
        }
    }

    set_manager(manager) {
        this.manager = manager;
    }

    show() {
        if (this.manager) {
            this.manager.on_popup_opening(this);
        }
        if (this.container_elem) {
            this.container_elem.classList.add("is-open");
        }
        if (this.backdrop_elem) {
            this.backdrop_elem.style.display = "block";
        }
        this.popup_elem.style.display = "block";
        this.scroll_elem.style.overflow = "hidden";
    }

    hide() {
        this.popup_elem.style.display = "none";

        const hasOpenPopup = this.manager
            ? this.manager.get_active_popup() !== this && this.manager.get_active_popup() !== null
            : false;

        if (!hasOpenPopup) {
            if (this.container_elem) {
                this.container_elem.classList.remove("is-open");
            }
            if (this.backdrop_elem) {
                this.backdrop_elem.style.display = "none";
            }
            this.scroll_elem.style.overflow = "";
        }

        if (this.manager && this.manager.get_active_popup() === this) {
            this.manager.clear_active_popup();
        }
    }

    get_root() {
        return this.popup_elem;
    }
}

export class PopupManager {
    constructor() {
        this.active_popup = null;
        this.popups = new Set();

        const backdrop = document.getElementById("popups-backdrop");
        if (backdrop) {
            backdrop.addEventListener("click", () => this.close_current());
        }

        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape" && this.active_popup) {
                this.close_current();
            }
        });
    }

    register(popup) {
        popup.set_manager(this);
        this.popups.add(popup);
        return popup;
    }

    on_popup_opening(popup) {
        if (this.active_popup && this.active_popup !== popup) {
            const previous = this.active_popup;
            this.active_popup = null;
            previous.hide();
        }
        this.active_popup = popup;
    }

    get_active_popup() {
        return this.active_popup;
    }

    clear_active_popup() {
        this.active_popup = null;
    }

    close_current() {
        if (this.active_popup) {
            const popup = this.active_popup;
            this.active_popup = null;
            popup.hide();
        }
    }

    close_all() {
        this.active_popup = null;
        for (const popup of this.popups) {
            popup.hide();
        }
    }
}
