/* Set the saved theme before the page is drawn, so there is no flash.
   The toggle button itself is handled in app.js. */
(function () {
    var saved = null;
    try { saved = localStorage.getItem("7fc-theme"); } catch (e) { }
    if (!saved && window.matchMedia &&
            window.matchMedia("(prefers-color-scheme: dark)").matches) {
        saved = "dark";
    }
    document.documentElement.setAttribute("data-theme", saved || "light");
})();
