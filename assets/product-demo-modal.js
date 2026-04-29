(function () {
  function ready(callback) {
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", callback);
      return;
    }

    callback();
  }

  ready(function () {
    var modal = document.querySelector("[data-bbmm-demo-modal]");
    if (!modal) {
      return;
    }

    var frame = modal.querySelector("[data-bbmm-demo-frame]");
    var title = modal.querySelector("#bbmm-demo-modal-title");
    var viewButtons = modal.querySelectorAll("[data-bbmm-demo-view]");
    var lastFocused = null;

    function setView(view) {
      var isMobile = view === "mobile";
      modal.classList.toggle("is-mobile-view", isMobile);

      viewButtons.forEach(function (button) {
        var active = button.getAttribute("data-bbmm-demo-view") === view;
        button.classList.toggle("is-active", active);
        button.setAttribute("aria-pressed", active ? "true" : "false");
      });
    }

    function closeModal() {
      modal.hidden = true;
      document.body.classList.remove("bbmm-demo-modal-open");
      setView("desktop");

      if (frame) {
        frame.setAttribute("src", "");
      }

      if (lastFocused && typeof lastFocused.focus === "function") {
        lastFocused.focus();
      }
    }

    function openModal(trigger) {
      var demoUrl = trigger.getAttribute("data-bbmm-demo-url") || trigger.getAttribute("href");
      var demoTitle = trigger.getAttribute("data-bbmm-demo-title") || "Product demo";

      if (!demoUrl) {
        return;
      }

      lastFocused = trigger;

      if (frame) {
        frame.setAttribute("src", demoUrl);
        frame.setAttribute("title", demoTitle);
      }

      if (title) {
        title.textContent = demoTitle;
      }

      setView("desktop");
      modal.hidden = false;
      document.body.classList.add("bbmm-demo-modal-open");
    }

    document.addEventListener("click", function (event) {
      var trigger = event.target.closest(".bbmm-demo-trigger");
      if (trigger) {
        event.preventDefault();
        openModal(trigger);
        return;
      }

      if (event.target.closest("[data-bbmm-demo-close]")) {
        event.preventDefault();
        closeModal();
        return;
      }

      var viewButton = event.target.closest("[data-bbmm-demo-view]");
      if (viewButton) {
        event.preventDefault();
        setView(viewButton.getAttribute("data-bbmm-demo-view") || "desktop");
      }
    });

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !modal.hidden) {
        closeModal();
      }
    });
  });
})();
