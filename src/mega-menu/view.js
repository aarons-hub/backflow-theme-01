/**
 * Use this file for JavaScript code that you want to run in the front-end
 * on posts/pages that contain this block.
 *
 * When this file is defined as the value of the `viewScript` property
 * in `block.json` it will be enqueued on the front end of the site.
 *
 * Example:
 *
 * ```js
 * {
 *   "viewScript": "file:./view.js"
 * }
 * ```
 *
 * If you're not making any changes to this file because your project doesn't need any
 * JavaScript running in the front-end, then you should delete this file and remove
 * the `viewScript` property from `block.json`.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-metadata/#view-script
 */

/* eslint-disable no-console */
/* eslint-enable no-console */

// Theme mega menu
class MegaMenu {
  constructor(options = {}) {
    this.selectors = {
      menuItem: ".mega-menu-item",
      button: ".mega-menu-button",
      content: ".mega-menu-content",
      closeBtn: ".theme-mega-menu-close-button, .menu-container__close-button",
      mobileItem: ".theme-mobile-menu-item",
      ...options.selectors,
    };

    this.breakpoint = options.breakpoint || 768;

    this.hoverState = new WeakMap();
    this.timeoutMap = new WeakMap();
    this.lockedOpen = new WeakMap(); // 👈 tracks click-opened menus

    this.init();
  }

  init() {
    this.createBackdrop();
    this.bindEvents();
    this.updateBackdrop();
  }

  get isMobile() {
    return window.matchMedia(`(max-width: ${this.breakpoint}px)`).matches;
  }

  createBackdrop() {
    if (!document.querySelector(".mega-menu-backdrop")) {
      this.backdrop = document.createElement("div");
      this.backdrop.className = "mega-menu-backdrop";
      document.body.prepend(this.backdrop);
    } else {
      this.backdrop = document.querySelector(".mega-menu-backdrop");
    }
  }

  bindEvents() {
    // Hover (desktop)
    document.addEventListener("mouseenter", this.handleEnter, true);
    document.addEventListener("mouseleave", this.handleLeave, true);

    // Click
    document.addEventListener("click", this.handleClick.bind(this));

    // ESC key
    document.addEventListener("keydown", this.handleKeydown.bind(this));

    // Backdrop hover closes menus opened by hover, not by click or keyboard
    if (this.backdrop) {
      this.backdrop.addEventListener("mouseenter", () => this.closeUnlocked());
    }
  }

  handleEnter = (e) => {
    if (!(e.target instanceof Element)) return;

    if (this.isMobile) return;

    const target = e.target.closest(
      `${this.selectors.button}, ${this.selectors.content}`,
    );
    if (!target) return;

    const menuItem = target.closest(this.selectors.menuItem);
    if (!menuItem) return;

    this.hoverState.set(menuItem, true);

    const button = menuItem.querySelector(this.selectors.button);

    if (this.timeoutMap.has(button)) {
      clearTimeout(this.timeoutMap.get(button));
      this.timeoutMap.delete(button);
    }

    // Only auto-open on hover if NOT click-locked
    if (target.matches(this.selectors.button) && !this.lockedOpen.get(button)) {
      this.openMenu(button);
    }
  };

  handleLeave = (e) => {
    if (!(e.target instanceof Element)) return;
    if (this.isMobile) return;

    const target = e.target.closest(
      `${this.selectors.button}, ${this.selectors.content}`,
    );
    if (!target) return;

    const menuItem = target.closest(this.selectors.menuItem);
    if (!menuItem) return;

    this.hoverState.set(menuItem, false);

    const button = menuItem.querySelector(this.selectors.button);

    const timeout = setTimeout(() => {
      const isHovering = this.hoverState.get(menuItem);
      const isLocked = this.lockedOpen.get(button);

      // Only close if NOT hovering and NOT click-locked
      if (!isHovering && !isLocked) {
        this.closeMenu(button);
      }
    }, 10000); // Adjust delay as needed

    this.timeoutMap.set(button, timeout);
  };

  handleClick(e) {
    if (!(e.target instanceof Element)) return;

    const btn = e.target.closest(this.selectors.button);
    const closeBtn = e.target.closest(this.selectors.closeBtn);

    // Click on menu button (ALL devices)
    if (btn) {
      const expanded = btn.getAttribute("aria-expanded") === "true";

      // Only close if a click opened it. If hover opened it, the click keeps it open.
      if (expanded && this.lockedOpen.get(btn)) {
        this.lockedOpen.set(btn, false);
        this.closeMenu(btn);
      } else {
        this.lockedOpen.set(btn, true);
        this.openMenu(btn);
      }

      return;
    }

    // Close buttons
    if (closeBtn) {
      const menuItem = closeBtn.closest(this.selectors.menuItem);
      const mobileItem = closeBtn.closest(this.selectors.mobileItem);

      if (menuItem) {
        const button = menuItem.querySelector(this.selectors.button);
        this.lockedOpen.set(button, false);
        this.closeMenu(button);
      }

      if (mobileItem) {
        const button = mobileItem.querySelector(
          `${this.selectors.button}.mobile`,
        );
        this.lockedOpen.set(button, false);
        this.closeMenu(button);
      }
    }

    // Click outside closes everything
    if (
      !e.target.closest(this.selectors.menuItem) &&
      !e.target.closest(this.selectors.mobileItem)
    ) {
      this.closeAll();
    }
  }

  handleKeydown(e) {
    if (e.key === "Escape") {
      this.closeAll();
    }
  }

  openMenu(button) {
    if (!button) return;

    // Close others
    document.querySelectorAll(this.selectors.button).forEach((btn) => {
      if (btn !== button) {
        btn.setAttribute("aria-expanded", "false");
        this.lockedOpen.set(btn, false);
      }
    });

    button.setAttribute("aria-expanded", "true");
    this.updateBackdrop();
  }

  closeMenu(button) {
    if (!button) return;

    button.setAttribute("aria-expanded", "false");
    this.lockedOpen.set(button, false);
    this.updateBackdrop();
  }

  closeUnlocked() {
    document
      .querySelectorAll(`${this.selectors.button}[aria-expanded="true"]`)
      .forEach((btn) => {
        if (!this.lockedOpen.get(btn)) {
          this.closeMenu(btn);
        }
      });
  }

  closeAll() {
    document
      .querySelectorAll(`${this.selectors.button}[aria-expanded="true"]`)
      .forEach((btn) => {
        btn.setAttribute("aria-expanded", "false");
        this.lockedOpen.set(btn, false);
      });

    this.updateBackdrop();
  }

  updateBackdrop() {
    const anyOpen = document.querySelector(
      `${this.selectors.button}[aria-expanded="true"]`,
    );

    if (this.backdrop) {
      this.backdrop.classList.toggle("active", !!anyOpen);
    }
  }
}

// Init
document.addEventListener("DOMContentLoaded", () => {
  new MegaMenu({
    breakpoint: 768, // match your CSS breakpoint
  });
});
