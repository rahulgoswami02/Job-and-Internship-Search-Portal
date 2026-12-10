(() => {
  const showNotice = (message) => {
    let notice = document.querySelector(".feature-toast");
    if (!notice) {
      notice = document.createElement("div");
      notice.className = "feature-toast";
      notice.setAttribute("role", "status");
      document.body.appendChild(notice);
    }
    notice.textContent = message;
    notice.classList.add("is-visible");
    window.clearTimeout(showNotice.timeout);
    showNotice.timeout = window.setTimeout(() => notice.classList.remove("is-visible"), 2600);
  };

  document.addEventListener("click", async (event) => {
    const button = event.target.closest("[data-share-url]");
    if (!button) return;
    const url = new URL(button.dataset.shareUrl, window.location.origin).href;
    const title = button.dataset.shareTitle || "Job opportunity";
    try {
      if (navigator.share) {
        await navigator.share({ title, url });
      } else {
        await navigator.clipboard.writeText(url);
        showNotice("Job link copied. Share it with someone who may be interested.");
      }
    } catch (error) {
      if (error.name !== "AbortError") showNotice("Could not share this link. Please try again.");
    }
  });
})();
