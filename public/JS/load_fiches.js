fetch("/DATA/products.json")
    .then(response => response.json())
    .then(({ products }) => {
        const productsBySku = new Map(products.map(product => [product.sku, product]));

        document.querySelectorAll(".product-card[data-sku]").forEach(card => {
            const product = productsBySku.get(card.dataset.sku);
            const image = card.querySelector("img");

            card.querySelector("h2").textContent = product.title;
            card.querySelectorAll("a").forEach(link => link.href = product.slug);

            image.hidden = !product.main_pic;
            if (product.main_pic) image.src = "/IMAGES/" + product.main_pic;

            card.querySelector("strong").textContent =
                new Intl.NumberFormat("fr-FR", { style: "currency", currency: "EUR" })
                    .format(product.price / 100) + " TTC";

            card.querySelector("button").addEventListener("click", () => addToCart(product.sku));
        });
    });