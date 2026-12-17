"use strict";

// Demo wholesale inquiry form: clears the entries instead of sending them.
(() => {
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
