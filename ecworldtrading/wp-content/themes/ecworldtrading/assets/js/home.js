"use strict";

// Featured Plants / New Arrivals tabs: each tab shows its own server-rendered panel.
(() => {
  const tabList = document.querySelector("[data-catalog-tabs]");
  if (!tabList) return;

  const tabs = [...tabList.querySelectorAll("[role='tab']")];

  function selectTab(tab) {
    tabs.forEach((option) => {
      const selected = option === tab;
      option.setAttribute("aria-selected", selected);
      option.tabIndex = selected ? 0 : -1;
      document.getElementById(option.getAttribute("aria-controls")).hidden = !selected;
    });
  }

  tabList.addEventListener("click", (event) => {
    const tab = event.target.closest("[role='tab']");
    if (tab) selectTab(tab);
  });

  tabList.addEventListener("keydown", (event) => {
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
})();
