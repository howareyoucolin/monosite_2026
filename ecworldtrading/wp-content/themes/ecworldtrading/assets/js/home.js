"use strict";

(() => {
  const params = new URLSearchParams(location.search);

  const catalogSection = document.querySelector(".catalog");

  if (catalogSection) {
    const cards = [...catalogSection.querySelectorAll("[data-categories]")];
    const tabList = catalogSection.querySelector("[role='tablist']");
    const tabs = [...catalogSection.querySelectorAll("[data-catalog-tab]")];
    const panel = catalogSection.querySelector("[role='tabpanel']");
    const requestedCategory = params.get("category");
    const category = cards.some((card) => card.dataset.categories.split(" ").includes(requestedCategory))
      ? requestedCategory
      : "all";
    const search = params.get("q")?.trim() ?? "";
    const searchWords = search ? search.toLowerCase().split(/\s+/) : [];
    const results = catalogSection.querySelector("[data-catalog-results]");
    const moreControls = catalogSection.querySelector("[data-catalog-more-controls]");
    const moreCopy = moreControls?.querySelector("[data-catalog-more-copy]");
    const more = moreControls?.querySelector("[data-catalog-more]");
    const previewCount = 8;
    let matching = [];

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
        const inCollection = card.dataset.collections.split(" ").includes(collection);
        const label = `${card.querySelector("h3").textContent} ${card.dataset.search}`.toLowerCase();
        return inCategory && inCollection && searchWords.every((word) => label.includes(word));
      });

      showCards(false);

      const count = matching.length;
      if (search) {
        results.textContent = count ? `${count} plant${count === 1 ? "" : "s"} found for “${search}”.` : `No plants found for “${search}”.`;
      } else if (!count) {
        results.textContent = "No plants are available in this collection yet.";
      }
      results.hidden = !search && count > 0;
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

    selectTab(tabs[0]);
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
})();
