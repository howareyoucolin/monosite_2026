"use strict";

(() => {
  const bambooThumbnails = document.querySelector("[data-bamboo-thumbnails]");
  if (bambooThumbnails) {
    const mainPhoto = document.querySelector("#bamboo-main-photo");
    const thumbnails = bambooThumbnails.querySelectorAll("button");

    bambooThumbnails.addEventListener("click", (event) => {
      const selected = event.target.closest("button");
      if (!selected) return;

      const image = selected.querySelector("img");
      mainPhoto.alt = image.alt;
      mainPhoto.width = Number(selected.dataset.width);
      mainPhoto.height = Number(selected.dataset.height);
      mainPhoto.src = selected.dataset.fullSrc;
      thumbnails.forEach((button) => button.setAttribute("aria-pressed", button === selected));
    });

    bambooThumbnails.hidden = false;
  }
})();
