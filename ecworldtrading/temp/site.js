"use strict";

const params = new URLSearchParams(location.search);
const requestedDesign = params.get("design");
const designs = ["a", "b", "c"];
const hasDesign = designs.includes(requestedDesign);
const designKey = "ecworld-header-preview";
let headerDesign = hasDesign ? requestedDesign : "b";

try {
  if (hasDesign) {
    sessionStorage.setItem(designKey, headerDesign);
  } else {
    const savedDesign = sessionStorage.getItem(designKey);
    if (designs.includes(savedDesign)) headerDesign = savedDesign;
  }
} catch {
  // The URL still selects a design when browser storage is unavailable.
}

document.documentElement.dataset.headerDesign = headerDesign;

const catalogSection = document.querySelector(".catalog");

if (catalogSection) {
  const cards = [...catalogSection.querySelectorAll("[data-categories]")];
  const tabList = catalogSection.querySelector("[role='tablist']");
  const tabs = [...catalogSection.querySelectorAll("[data-catalog-tab]")];
  const panel = catalogSection.querySelector("[role='tabpanel']");
  const requestedCategory = params.get("category");
  const category = tabList && ["tropical", "easy"].includes(requestedCategory) ? requestedCategory : "all";
  const search = params.get("q")?.trim() ?? "";
  const searchWords = search ? search.toLowerCase().split(/\s+/) : [];
  const results = catalogSection.querySelector("[data-catalog-results]");
  const moreControls = catalogSection.querySelector("[data-catalog-more-controls]");
  const moreCopy = moreControls?.querySelector("[data-catalog-more-copy]");
  const more = moreControls?.querySelector("[data-catalog-more]");
  const confirmation = catalogSection.querySelector(".cart-confirmation");
  const previewCount = 8;
  let matching = [];

  const cartKey = "ecworld-demo-cart";
  const cartSummary = document.querySelector(".header-cart");
  const cartCount = cartSummary.querySelector(".cart-count");
  const cartHeading = document.querySelector("[data-cart-heading]");
  const cartList = document.querySelector("[data-cart-items]");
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

  if (search) document.querySelector("[data-plant-search]").value = search;

  if (params.get("pricing") === "preview") {
    catalogSection.querySelector("[data-pricing-preview]").hidden = false;
    catalogSection.querySelectorAll("[data-sample-price]").forEach((price) => {
      price.textContent = price.dataset.samplePrice;
    });
  }

  catalogSection.addEventListener("click", (event) => {
    const button = event.target.closest("[data-add-to-cart]");
    if (!button) return;

    const card = button.closest(".plant-card");
    const key = card.dataset.cartVariant ?? new URL(card.querySelector("a").href).search;
    const size = new URLSearchParams(key).get("size");
    const label = `${card.querySelector("h2, h3").textContent}, ${size}-inch pot`;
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

  function showCards(expanded) {
    const visible = new Set(expanded || !more ? matching : matching.slice(0, previewCount));
    cards.forEach((card) => { card.hidden = !visible.has(card); });
    if (more) {
      moreControls.hidden = matching.length <= previewCount;
      moreCopy.hidden = expanded;
      more.setAttribute("aria-expanded", expanded);
      more.textContent = expanded ? "Show fewer plants" : "View More Plants";
    }
  }

  function filterCards(collection) {
    matching = cards.filter((card) => {
      const inCategory = category === "all" || card.dataset.categories.split(" ").includes(category);
      const inCollection = collection === "all" || card.dataset.collections?.split(" ").includes(collection);
      const label = `${card.querySelector("h2, h3").textContent} ${card.dataset.search}`.toLowerCase();
      return inCategory && inCollection && searchWords.every((word) => label.includes(word));
    });

    showCards(false);

    if (search) {
      const count = matching.length;
      results.textContent = count ? `${count} plant${count === 1 ? "" : "s"} found for “${search}”.` : `No plants found for “${search}”.`;
      results.hidden = false;
    }
  }

  function selectTab(tab) {
    tabs.forEach((option) => {
      option.setAttribute("aria-selected", option === tab);
      option.tabIndex = option === tab ? 0 : -1;
    });
    panel.setAttribute("aria-labelledby", tab.id);
    filterCards(tab.dataset.catalogTab);
  }

  tabList?.addEventListener("click", (event) => {
    const tab = event.target.closest("[data-catalog-tab]");
    if (tab) selectTab(tab);
  });

  tabList?.addEventListener("keydown", (event) => {
    const current = tabs.indexOf(event.target);
    if (current === -1) return;
    const next = {
      ArrowLeft: (current + tabs.length - 1) % tabs.length,
      ArrowRight: (current + 1) % tabs.length,
      Home: 0,
      End: tabs.length - 1,
    }[event.key];
    if (next === undefined) return;
    event.preventDefault();
    selectTab(tabs[next]);
    tabs[next].focus();
  });

  more?.addEventListener("click", () => {
    const expanded = more.getAttribute("aria-expanded") !== "true";
    showCards(expanded);
    if (expanded) matching[previewCount].querySelector("a").focus();
  });

  if (tabs.length) selectTab(tabs[0]);
  else filterCards("all");
}

const inquiryForm = document.querySelector("[data-inquiry-form]");
if (inquiryForm) {
  const inquiryStatus = inquiryForm.querySelector("[data-inquiry-status]");
  inquiryForm.addEventListener("submit", (event) => {
    event.preventDefault();
    inquiryForm.reset();
    inquiryStatus.textContent = "Demo complete. Your entries were cleared.";
  });
}

const requestedPlant = params.get("plant");
const plantDetailTemplate = document.querySelector("#plant-detail-template");
if (plantDetailTemplate && requestedPlant && requestedPlant !== "lucky-bamboo") {
  document.querySelector("[data-bamboo-product]").replaceWith(plantDetailTemplate.content.cloneNode(true));
  document.querySelector('meta[name="description"]').content = "Explore plant specifications and care information from EC World Trading.";
}

const bambooThumbnails = document.querySelector("[data-bamboo-thumbnails]");
if (bambooThumbnails) {
  const mainPhoto = document.querySelector("#bamboo-main-photo");
  const thumbnails = bambooThumbnails.querySelectorAll("button");

  bambooThumbnails.addEventListener("click", (event) => {
    const selected = event.target.closest("button");
    if (!selected) return;

    const image = selected.querySelector("img");
    mainPhoto.src = image.src;
    mainPhoto.alt = image.alt;
    thumbnails.forEach((button) => button.setAttribute("aria-pressed", button === selected));
  });

  bambooThumbnails.hidden = false;
}

const product = document.querySelector("[data-product]");

if (product) {
  const catalog = new Map([
    ["monstera", {
      name: "Monstera",
      botanical: "Monstera deliciosa",
      category: "Tropical foliage",
      description: "Glossy, heart-shaped leaves develop distinctive splits as the plant matures. An upright habit and broad foliage make this a standout on the plant bench.",
      image: "monstera.jpg",
      sizes: [4, 6, 8],
      defaultSize: 6,
      light: "Bright, indirect light",
      water: "Water when the top layer of soil dries.",
    }],
    ["pothos", {
      name: "Golden Pothos",
      botanical: "Epipremnum aureum",
      category: "Trailing foliage",
      description: "Heart-shaped leaves with warm gold markings grow along trailing stems. Display it on a high shelf or let the vines drape over the edge of a planter.",
      image: "pothos.jpg",
      sizes: [4, 6],
      defaultSize: 4,
      light: "Medium to bright, indirect light",
      water: "Let the top layer of soil dry between waterings.",
    }],
    ["zz", {
      name: "ZZ Plant",
      botanical: "Zamioculcas zamiifolia",
      category: "Easy-care foliage",
      description: "Glossy leaflets line the upright stems on this compact plant. Its tidy shape makes it a good fit for shelves, desks, and smaller displays.",
      image: "zz.jpg",
      sizes: [4, 6],
      defaultSize: 6,
      light: "Low to bright, indirect light",
      water: "Let the potting mix dry out between waterings.",
    }],
    ["snake", {
      name: "Snake Plant",
      botanical: "Dracaena trifasciata",
      category: "Easy-care foliage",
      description: "Upright, striped leaves give this plant a sculptural silhouette that fits neatly into a display.",
      image: "snake.jpg",
      sizes: [4, 6],
      defaultSize: 6,
      light: "Indirect light",
      water: "Let the potting mix dry between waterings.",
    }],
    ["rubber-plant", {
      name: "Rubber Plant",
      botanical: "Ficus elastica ‘Burgundy’",
      category: "Tropical foliage",
      description: "Thick, dark glossy leaves grow on upright stems, with new leaves emerging from burgundy sheaths.",
      image: "rubber-plant-cutout.webp",
      sizes: [4],
      defaultSize: 4,
      light: "Bright, indirect light",
      water: "Let the top layer of potting mix dry between waterings.",
    }],
    ["spider-plant", {
      name: "Spider Plant",
      botanical: "Chlorophytum comosum ‘Vittatum’",
      category: "Easy-care foliage",
      description: "Slim, cream-striped leaves arch outward in a fountain shape.",
      image: "spider-plant-cutout.webp",
      sizes: [4],
      defaultSize: 4,
      light: "Bright, indirect light",
      water: "Let the top layer of potting mix dry between waterings.",
    }],
    ["peace-lily", {
      name: "Peace Lily",
      botanical: "Spathiphyllum",
      category: "Flowering houseplant",
      description: "White spathes rise above a mound of glossy, lance-shaped green leaves.",
      image: "peace-lily-cutout.webp",
      sizes: [4],
      defaultSize: 4,
      light: "Medium to bright, indirect light",
      water: "Keep the potting mix lightly moist.",
    }],
    ["bird-nest-fern", {
      name: "Bird’s Nest Fern",
      botanical: "Asplenium nidus",
      category: "Tropical foliage",
      description: "Broad, wavy fronds unfurl from a central rosette.",
      image: "bird-nest-fern-cutout.webp",
      sizes: [4],
      defaultSize: 4,
      light: "Medium to bright, indirect light",
      water: "Keep the potting mix lightly moist and water around the crown.",
    }],
  ]);

  const plant = catalog.get(requestedPlant) ?? catalog.get("monstera");
  const requestedSize = Number(params.get("size"));
  const initialSize = plant.sizes.includes(requestedSize) ? requestedSize : plant.defaultSize;
  const fields = ["name", "botanical", "category", "description", "light", "water"];

  fields.forEach((field) => {
    product.querySelectorAll(`[data-${field}]`).forEach((element) => {
      element.textContent = plant[field];
    });
  });

  document.title = `${plant.name} | EC World Trading`;
  const photo = product.querySelector(".product-image");
  const image = photo.querySelector("img");
  image.src = `assets/images/${plant.image}`;
  image.alt = `${plant.name} in a charcoal nursery pot`;

  const sizeOptions = product.querySelector("[data-sizes]");
  const selectedSize = product.querySelector("[data-selected-size]");
  selectedSize.textContent = `${initialSize}-inch pot`;

  const sizeButtons = plant.sizes.map((size) => {
    const option = document.createElement("button");
    option.type = "button";
    option.textContent = `${size}″`;
    option.setAttribute("aria-label", `${size}-inch pot`);
    option.setAttribute("aria-pressed", size === initialSize);
    option.addEventListener("click", () => {
      sizeButtons.forEach((button) => button.setAttribute("aria-pressed", button === option));
      selectedSize.textContent = `${size}-inch pot`;
    });
    return option;
  });

  sizeOptions.append(...sizeButtons);
  sizeOptions.hidden = false;

  const gallery = product.querySelector("[data-gallery]");
  const viewButtons = [...gallery.querySelectorAll("button")];
  gallery.hidden = false;

  gallery.addEventListener("click", (event) => {
    const button = event.target.closest("button");
    if (!button) return;

    const detail = button.hasAttribute("data-detail");
    viewButtons.forEach((option) => option.setAttribute("aria-pressed", option === button));
    photo.classList.toggle("is-detailed", detail);
    image.alt = detail ? `Close-up of ${plant.name} foliage` : `${plant.name} in a charcoal nursery pot`;
  });
}
