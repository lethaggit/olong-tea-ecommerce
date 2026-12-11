(function () {
    "use strict";

    var body = document.body;

    /* ----------------------------------------------------------------------
       Header Search Overlay (matches SearchToggle.tsx)
       ---------------------------------------------------------------------- */
    var header = document.getElementById("sf-header");
    var searchOpenBtn = document.getElementById("sf-search-open");
    var searchCloseBtn = document.getElementById("sf-search-close");
    var searchOverlay = document.getElementById("sf-search-overlay");
    var searchBackdrop = document.getElementById("sf-search-backdrop");
    var searchInput = document.getElementById("sf-header-search-input");

    function setSearchOpen(open) {
        if (!header || !searchOverlay) return;
        header.classList.toggle("is-search-open", open);
        if (searchBackdrop) {
            searchBackdrop.classList.toggle("is-open", open);
        }
        if (searchOpenBtn) {
            searchOpenBtn.setAttribute("aria-expanded", String(open));
        }
        searchOverlay.setAttribute("aria-hidden", String(!open));
        if (open) {
            closeAllSheets();
            if (searchInput) {
                setTimeout(function () {
                    searchInput.focus();
                    searchInput.select();
                }, 60);
            }
        } else if (searchOpenBtn) {
            searchOpenBtn.focus();
        }
    }

    if (searchOpenBtn) {
        searchOpenBtn.addEventListener("click", function () {
            setSearchOpen(true);
        });
    }
    if (searchCloseBtn) {
        searchCloseBtn.addEventListener("click", function () {
            setSearchOpen(false);
        });
    }
    if (searchBackdrop) {
        searchBackdrop.addEventListener("click", function () {
            setSearchOpen(false);
        });
    }

    /* ----------------------------------------------------------------------
       Slide-out Sheets: Left Navigation Menu & Right Cart Drawer
       ---------------------------------------------------------------------- */
    var sheets = {
        menu: {
            panel: document.getElementById("sf-menu-sheet"),
            backdrop: document.querySelector('[data-sheet-backdrop="menu"]'),
            trigger: document.getElementById("sf-menu-toggle")
        },
        cart: {
            panel: document.getElementById("sf-cart-sheet"),
            backdrop: document.querySelector('[data-sheet-backdrop="cart"]'),
            trigger: document.getElementById("sf-cart-trigger")
        }
    };

    function updateBodyLock() {
        var anyOpen = false;
        Object.keys(sheets).forEach(function (key) {
            if (sheets[key].panel && sheets[key].panel.classList.contains("is-open")) {
                anyOpen = true;
            }
        });
        var lightbox = document.getElementById("sf-lightbox");
        if (lightbox && lightbox.classList.contains("is-open")) {
            anyOpen = true;
        }
        body.classList.toggle("sf-no-scroll", anyOpen);
    }

    function setSheetOpen(name, open) {
        var sheet = sheets[name];
        if (!sheet || !sheet.panel) return;

        if (open) {
            Object.keys(sheets).forEach(function (other) {
                if (other !== name) setSheetOpen(other, false);
            });
            if (header && header.classList.contains("is-search-open")) {
                setSearchOpen(false);
            }
        }

        sheet.panel.classList.toggle("is-open", open);
        sheet.panel.setAttribute("aria-hidden", String(!open));
        if (sheet.backdrop) {
            sheet.backdrop.classList.toggle("is-open", open);
        }
        if (sheet.trigger) {
            if (name === "menu") {
                sheet.trigger.classList.add("has-interacted");
            }
            sheet.trigger.classList.toggle("is-open", open);
            sheet.trigger.setAttribute("aria-expanded", String(open));
        }

        updateBodyLock();
    }

    function closeAllSheets() {
        setSheetOpen("menu", false);
        setSheetOpen("cart", false);
    }

    if (sheets.menu.trigger) {
        sheets.menu.trigger.addEventListener("click", function () {
            var isOpen = sheets.menu.panel && sheets.menu.panel.classList.contains("is-open");
            setSheetOpen("menu", !isOpen);
        });
    }

    if (sheets.cart.trigger && sheets.cart.panel) {
        sheets.cart.trigger.addEventListener("click", function (event) {
            if (sheets.cart.trigger.getAttribute("data-cart-drawer") === "true") {
                event.preventDefault();
                var isOpen = sheets.cart.panel.classList.contains("is-open");
                setSheetOpen("cart", !isOpen);
            }
        });
    }

    document.querySelectorAll("[data-sheet-close]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            var target = btn.getAttribute("data-sheet-close");
            if (target && sheets[target]) {
                setSheetOpen(target, false);
            } else {
                closeAllSheets();
            }
        });
    });

    document.querySelectorAll("[data-sheet-backdrop]").forEach(function (backdrop) {
        backdrop.addEventListener("click", function () {
            var target = backdrop.getAttribute("data-sheet-backdrop");
            if (target && sheets[target]) {
                setSheetOpen(target, false);
            }
        });
    });

    document.querySelectorAll("#sf-menu-sheet a").forEach(function (link) {
        link.addEventListener("click", function () {
            setSheetOpen("menu", false);
        });
    });

    /* ----------------------------------------------------------------------
       Quantity Picker Steppers (Product Detail, Cart Page & Cart Drawer)
       ---------------------------------------------------------------------- */
    document.querySelectorAll("[data-qty-picker]").forEach(function (picker) {
        var input = picker.querySelector("input[name='quantity']");
        var decBtn = picker.querySelector("[data-qty-dec]");
        var incBtn = picker.querySelector("[data-qty-inc]");
        var autoSubmit = picker.getAttribute("data-auto-submit") === "true";

        if (!input) return;

        function bounds() {
            var min = parseInt(input.getAttribute("min") || "1", 10);
            var max = parseInt(input.getAttribute("max") || "99", 10);
            return { min: isNaN(min) ? 1 : min, max: isNaN(max) ? 99 : max };
        }

        function syncButtons() {
            var b = bounds();
            var val = parseInt(input.value, 10) || b.min;
            if (decBtn) decBtn.disabled = input.disabled || val <= b.min;
            if (incBtn) incBtn.disabled = input.disabled || val >= b.max;
        }

        function changeBy(delta) {
            if (input.disabled) return;
            var b = bounds();
            var current = parseInt(input.value, 10);
            if (isNaN(current)) current = b.min;
            var next = Math.min(b.max, Math.max(b.min, current + delta));
            if (next !== current) {
                input.value = String(next);
                syncButtons();
                if (autoSubmit && input.form) {
                    input.form.submit();
                }
            }
        }

        if (decBtn) {
            decBtn.addEventListener("click", function () {
                changeBy(-1);
            });
        }
        if (incBtn) {
            incBtn.addEventListener("click", function () {
                changeBy(1);
            });
        }

        input.addEventListener("input", syncButtons);
        syncButtons();
    });

    /* ----------------------------------------------------------------------
       Product Media Lightbox (matches MediaLightbox.tsx)
       ---------------------------------------------------------------------- */
    var lightbox = document.getElementById("sf-lightbox");
    var lightboxOpen = document.getElementById("sf-lightbox-open");
    var lightboxClose = document.getElementById("sf-lightbox-close");

    function setLightboxOpen(open) {
        if (!lightbox) return;
        lightbox.classList.toggle("is-open", open);
        lightbox.setAttribute("aria-hidden", String(!open));
        updateBodyLock();
        if (open && lightboxClose) {
            lightboxClose.focus();
        } else if (!open && lightboxOpen) {
            lightboxOpen.focus();
        }
    }

    if (lightboxOpen && lightbox) {
        lightboxOpen.addEventListener("click", function () {
            setLightboxOpen(true);
        });
    }
    if (lightboxClose) {
        lightboxClose.addEventListener("click", function () {
            setLightboxOpen(false);
        });
    }
    if (lightbox) {
        lightbox.addEventListener("click", function (event) {
            if (event.target === lightbox) {
                setLightboxOpen(false);
            }
        });
    }

    /* ----------------------------------------------------------------------
       Checkout Mobile Summary Toggle (matches (checkout)/layout.tsx)
       ---------------------------------------------------------------------- */
    var mobileSummaryToggle = document.getElementById("sf-checkout-summary-toggle");
    var mobileSummaryPanel = document.getElementById("sf-checkout-summary-panel");
    var mobileSummaryLabel = document.getElementById("sf-checkout-summary-label");

    if (mobileSummaryToggle && mobileSummaryPanel) {
        mobileSummaryToggle.addEventListener("click", function () {
            var expanded = mobileSummaryToggle.getAttribute("aria-expanded") === "true";
            var next = !expanded;
            mobileSummaryToggle.setAttribute("aria-expanded", String(next));
            mobileSummaryPanel.classList.toggle("is-open", next);
            if (mobileSummaryLabel) {
                mobileSummaryLabel.textContent = next
                    ? "Ẩn tóm tắt đơn hàng"
                    : "Hiển thị tóm tắt đơn hàng";
            }
        });
    }

    /* ----------------------------------------------------------------------
       Alert Dismiss Buttons
       ---------------------------------------------------------------------- */
    document.querySelectorAll("[data-alert-close]").forEach(function (btn) {
        btn.addEventListener("click", function () {
            var alert = btn.closest(".sf-alert");
            if (alert) alert.remove();
        });
    });

    /* ----------------------------------------------------------------------
       Global Escape Key Handler
       ---------------------------------------------------------------------- */
    document.addEventListener("keydown", function (event) {
        if (event.key !== "Escape") return;
        if (lightbox && lightbox.classList.contains("is-open")) {
            setLightboxOpen(false);
            return;
        }
        if (header && header.classList.contains("is-search-open")) {
            setSearchOpen(false);
            return;
        }
        closeAllSheets();
    });
})();
