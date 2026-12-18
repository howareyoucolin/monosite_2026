"use strict";

(() => {
  const toggle = document.querySelector(".menu-toggle");
  const menu = document.getElementById("mobile-menu");
  const nav = document.getElementById("main-navigation");
  const search = document.querySelector(".header-search");
  const actions = document.querySelector(".header-actions");
  const mobile = window.matchMedia("(max-width: 740px)");

  // Move the existing form and links so searches survive a viewport change.
  function updateLayout() {
    menu.close();
    toggle.hidden = !mobile.matches;
    if (mobile.matches) {
      menu.append(search, nav);
    } else {
      actions.before(search);
      menu.after(nav);
    }
  }

  toggle.addEventListener("click", () => {
    menu.showModal();
    toggle.setAttribute("aria-expanded", "true");
  });
  menu.addEventListener("close", () => toggle.setAttribute("aria-expanded", "false"));
  menu.querySelector(".menu-close").addEventListener("click", () => menu.close());
  nav.addEventListener("click", (event) => {
    if (event.target.closest("a")) menu.close();
  });
  mobile.addEventListener("change", updateLayout);
  updateLayout();
})();
