"use strict";

// Demo cart: keeps product quantities in sessionStorage and renders them in the header on every page.
(() => {
  const cartSummary = document.querySelector(".header-cart");
  if (!cartSummary) return;

  const cartKey = "ecworld-demo-cart";
  const cartCount = cartSummary.querySelector(".cart-count");
  const cartHeading = document.querySelector("[data-cart-heading]");
  const cartList = document.querySelector("[data-cart-items]");
  const cartStatus = document.querySelector("[data-cart-status]");
  let cart = new Map();

  function renderCart() {
    let count = 0;
    const lines = [];
    for (const { label, quantity } of cart.values()) {
      count += quantity;
      const line = document.createElement("li");
      line.textContent = `${label} × ${quantity}`;
      lines.push(line);
    }
    cartCount.textContent = count;
    cartSummary.setAttribute("aria-label", `Shopping cart, ${count} ${count === 1 ? "item" : "items"}`);
    cartHeading.textContent = count ? "Your cart" : "Your cart is empty";
    cartList.replaceChildren(...lines);
    cartList.hidden = count === 0;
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
    if (cartStatus) cartStatus.textContent = `${label} added to cart. Quantity ${quantity}.`;
  });
})();
