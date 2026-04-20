(() => {
    const body = document.body;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? "";
    const cartEndpoint = body?.dataset.cartEndpoint ?? "";
    const searchEndpoint = body?.dataset.searchEndpoint ?? "";

    const toast = (message, type = "default") => {
        const stack = document.getElementById("toastStack");
        if (!stack) {
            return;
        }

        const item = document.createElement("div");
        item.className = `toast ${type}`.trim();
        item.textContent = message;
        stack.appendChild(item);

        window.setTimeout(() => {
            item.remove();
        }, 3200);
    };

    const updateCartCount = (count) => {
        document.querySelectorAll("[data-cart-count]").forEach((node) => {
            node.textContent = String(count);
        });
    };

    const encodePayload = (payload) => new URLSearchParams(payload);

    const postCart = async (payload) => {
        const response = await fetch(cartEndpoint, {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
                "X-Requested-With": "XMLHttpRequest",
                "X-CSRF-Token": csrfToken
            },
            body: encodePayload(payload)
        });

        return response.json();
    };

    document.querySelectorAll("[data-dismissible] button").forEach((button) => {
        button.addEventListener("click", () => {
            button.closest("[data-dismissible]")?.remove();
        });
    });

    const menuToggle = document.querySelector("[data-menu-toggle]");
    const nav = document.querySelector("[data-site-nav]");
    if (menuToggle && nav) {
        menuToggle.addEventListener("click", () => {
            nav.classList.toggle("open");
        });
    }

    document.querySelectorAll("form[data-cart-form]").forEach((form) => {
        form.addEventListener("submit", async (event) => {
            event.preventDefault();

            if (!cartEndpoint) {
                form.submit();
                return;
            }

            const button = form.querySelector("button[type='submit']");
            const data = Object.fromEntries(new FormData(form).entries());

            if (button) {
                button.disabled = true;
            }

            try {
                const result = await postCart(data);

                if (result.redirect) {
                    window.location.href = result.redirect;
                    return;
                }

                if (!result.success) {
                    toast(result.message || "Unable to update cart.", "error");
                    return;
                }

                updateCartCount(result.count ?? 0);
                toast(result.message || "Cart updated.", "success");

                if (form.matches("[data-cart-page-form]")) {
                    const row = form.closest("[data-cart-row]");
                    if (row && data.action === "remove") {
                        row.remove();
                    }

                    if (typeof result.subtotal_formatted === "string") {
                        document.querySelectorAll("[data-cart-subtotal]").forEach((node) => {
                            node.textContent = result.subtotal_formatted;
                        });
                    }

                    if (typeof result.item_total_formatted === "string" && row) {
                        const target = row.querySelector("[data-line-total]");
                        if (target) {
                            target.textContent = result.item_total_formatted;
                        }
                    }

                    if ((result.count ?? 0) === 0) {
                        window.location.reload();
                    }
                }
            } catch (error) {
                toast("Something went wrong while updating the cart.", "error");
            } finally {
                if (button) {
                    button.disabled = false;
                }
            }
        });
    });

    document.querySelectorAll("[data-cart-quantity]").forEach((input) => {
        input.addEventListener("change", () => {
            const form = input.closest("form[data-cart-form]");
            if (!form) {
                return;
            }

            const quantityInput = form.querySelector("[name='quantity']");
            if (quantityInput && Number(quantityInput.value) < 1) {
                quantityInput.value = "1";
            }

            form.requestSubmit();
        });
    });

    const searchInputs = document.querySelectorAll("[data-live-search]");
    searchInputs.forEach((input) => {
        const suggestions = input.parentElement?.querySelector("[data-search-results]");
        let timerId = 0;

        const clearSuggestions = () => {
            if (suggestions) {
                suggestions.innerHTML = "";
                suggestions.classList.remove("active");
            }
        };

        input.addEventListener("input", () => {
            const query = input.value.trim();
            window.clearTimeout(timerId);

            if (query.length < 2 || !searchEndpoint || !suggestions) {
                clearSuggestions();
                return;
            }

            timerId = window.setTimeout(async () => {
                try {
                    const response = await fetch(`${searchEndpoint}?q=${encodeURIComponent(query)}`, {
                        headers: { "X-Requested-With": "XMLHttpRequest" }
                    });
                    const data = await response.json();

                    if (!Array.isArray(data.products) || data.products.length === 0) {
                        clearSuggestions();
                        return;
                    }

                    suggestions.innerHTML = "";
                    data.products.forEach((product) => {
                        const link = document.createElement("a");
                        link.href = product.url;
                        link.innerHTML = `<strong>${product.name}</strong><span class="muted">${product.category} · ${product.price}</span>`;
                        suggestions.appendChild(link);
                    });
                    suggestions.classList.add("active");
                } catch (error) {
                    clearSuggestions();
                }
            }, 220);
        });

        input.addEventListener("blur", () => {
            window.setTimeout(clearSuggestions, 180);
        });
    });
})();
