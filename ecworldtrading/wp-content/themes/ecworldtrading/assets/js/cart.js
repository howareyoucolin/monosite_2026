"use strict";

// Demo cart: keeps product quantities in sessionStorage and renders them in the header on every page.
(() => {
  const cartLink = document.querySelector(".header-cart");
  if (!cartLink) return;

  const cartKey = "ecworld-demo-cart";
  const cartCount = cartLink.querySelector(".cart-count");
  const confirmation = document.querySelector(".cart-confirmation");
  let cart = new Map();

  function renderCart() {
    let count = 0;
    for (const { quantity } of cart.values()) {
      count += quantity;
    }
    cartCount.textContent = count;
    cartLink.setAttribute("aria-label", `Shopping cart, ${count} ${count === 1 ? "item" : "items"}`);
  }

  function loadCart() {
    try {
      cart = new Map(JSON.parse(sessionStorage.getItem(cartKey) ?? "[]"));
    } catch {
      // The demo can still keep cart items in memory for the current page.
    }
    renderCart();
  }

  loadCart();
  window.addEventListener("pageshow", (event) => {
    if (event.persisted) loadCart();
  });

  document.addEventListener("click", (event) => {
    const button = event.target.closest("[data-add-to-cart]");
    if (!button || button.disabled) return;

    const card = button.closest("[data-product-id]");
    const key = `product:${card.dataset.productId}`;
    const label = card.querySelector("h2, h3").textContent;
    const quantity = (cart.get(key)?.quantity ?? 0) + 1;
    cart.set(key, { label, quantity });
    try {
      sessionStorage.setItem(cartKey, JSON.stringify([...cart]));
    } catch {
      // The current page still has the cart in memory.
    }
    renderCart();
    if (confirmation) {
      confirmation.querySelector("#cart-confirmation-item").textContent = `${label} · Quantity: ${quantity}`;
      confirmation.showModal();
    }
  });
})();
