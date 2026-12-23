import '../css/ModulosAdmi.css';
import '../css/panel-formularios.css';
import '../css/cms.css';
import './AppSistema.js';
import './Validaciones.js';

if (document.body.classList.contains('ui-panel')) {
  import('./ui/index.js');
}

(function () {
  'use strict';

  var sidebar = document.getElementById('sidebar');
  var menuButton = document.getElementById('menu-toggle') || document.getElementById('sidebar-toggle');
  var closeButton = document.getElementById('sidebar-close');
  var overlay = document.getElementById('sidebar-overlay');
  var root = document.documentElement;
  var desktopQuery = window.matchMedia('(min-width: 1100px)');

  if (sidebar && !menuButton) {
    menuButton = document.createElement('button');
    menuButton.className = 'sidebar-toggle menu-fallback-toggle';
    menuButton.id = 'menu-toggle';
    menuButton.type = 'button';
    menuButton.setAttribute('aria-label', 'Alternar menú');
    menuButton.setAttribute('aria-controls', 'sidebar');
    menuButton.innerHTML = '<span aria-hidden="true">☰</span>';
    document.body.appendChild(menuButton);
  }

  if (sidebar && !closeButton) {
    closeButton = document.createElement('button');
    closeButton.className = 'sidebar-close';
    closeButton.type = 'button';
    closeButton.setAttribute('aria-label', 'Cerrar menú');
    closeButton.innerHTML = '<span aria-hidden="true">×</span>';
    sidebar.prepend(closeButton);
  }

  if (sidebar && !overlay) {
    overlay = document.createElement('button');
    overlay.className = 'sidebar-overlay';
    overlay.id = 'sidebar-overlay';
    overlay.type = 'button';
    overlay.setAttribute('aria-label', 'Cerrar menú');
    overlay.setAttribute('aria-hidden', 'true');
    document.body.prepend(overlay);
  }

  if (sidebar && menuButton && closeButton && overlay) {
    var isOpen = function () {
      return root.classList.contains('menu-open');
    };

    var setOpen = function (open, returnFocus, persist) {
      root.classList.toggle('menu-open', open);
      sidebar.classList.toggle('open', open);
      sidebar.setAttribute('aria-hidden', String(!open));
      if (open) sidebar.removeAttribute('inert');
      else sidebar.setAttribute('inert', '');
      overlay.classList.toggle('is-visible', open && !desktopQuery.matches);
      overlay.setAttribute('aria-hidden', String(desktopQuery.matches || !open));
      menuButton.setAttribute('aria-expanded', String(open));
      document.body.classList.toggle('drawer-open', open);

      if (persist && desktopQuery.matches) {
        try { window.localStorage.setItem('iskali.menu', open ? 'open' : 'closed'); } catch (_error) {}
      }
      if (returnFocus) menuButton.focus();
    };

    var closeDrawer = function () {
      setOpen(false, true, true);
    };

    var openDrawer = function () {
      if (isOpen()) return;
      setOpen(true, false, true);
      if (!desktopQuery.matches) {
        var firstLink = sidebar.querySelector('a[href]');
        if (firstLink) firstLink.focus();
        else closeButton.focus();
      }
    };

    var desktopMode = desktopQuery.matches;
    if (!desktopMode) {
      setOpen(false, false, false);
    } else {
      setOpen(isOpen(), false, false);
    }

    var navSection = sidebar.querySelector('.nav-section');
    if (navSection) {
      try {
        navSection.scrollTop = Number(window.sessionStorage.getItem('iskali.menu.scroll') || 0);
      } catch (_error) {}
      navSection.addEventListener('scroll', function () {
        try { window.sessionStorage.setItem('iskali.menu.scroll', String(navSection.scrollTop)); } catch (_error) {}
      }, { passive: true });

      var activeLink = navSection.querySelector('[aria-current="page"]');
      if (activeLink) {
        var linkTop = activeLink.offsetTop - navSection.offsetTop;
        if (linkTop < navSection.scrollTop) navSection.scrollTop = linkTop;
        else if (linkTop + activeLink.offsetHeight > navSection.scrollTop + navSection.clientHeight) {
          navSection.scrollTop = linkTop + activeLink.offsetHeight - navSection.clientHeight;
        }
      }
    }
    root.removeAttribute('data-menu-initializing');

    menuButton.addEventListener('click', function () {
      if (isOpen()) closeDrawer();
      else openDrawer();
    });

    closeButton.addEventListener('click', closeDrawer);
    overlay.addEventListener('click', function () {
      if (!desktopQuery.matches) closeDrawer();
    });

    sidebar.querySelectorAll('a[href]').forEach(function (link) {
      link.addEventListener('click', function () {
        if (!desktopQuery.matches) closeDrawer();
      });
    });

    var handleBreakpointChange = function (event) {
      if (event.matches === desktopMode) return;
      desktopMode = event.matches;
      if (!desktopMode) {
        setOpen(false, false, false);
        return;
      }
      var saved = null;
      try { saved = window.localStorage.getItem('iskali.menu'); } catch (_error) {}
      setOpen(saved === null ? window.innerWidth >= 1280 : saved === 'open', false, false);
    };

    if (desktopQuery.addEventListener) {
      desktopQuery.addEventListener('change', handleBreakpointChange);
    } else {
      desktopQuery.addListener(handleBreakpointChange);
    }

    document.addEventListener('keydown', function (event) {
      if (!isOpen()) return;

      if (event.key === 'Escape') {
        closeDrawer();
        return;
      }

      if (event.key !== 'Tab') return;

      var focusable = sidebar.querySelectorAll('a[href], button:not([disabled])');
      if (focusable.length === 0) {
        event.preventDefault();
        closeButton.focus();
        return;
      }

      var first = focusable[0];
      var last = focusable[focusable.length - 1];
      if (!sidebar.contains(document.activeElement)) {
        event.preventDefault();
        first.focus();
      } else if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    });
  }

  if (!document.getElementById('toast')) {
    var toast = document.createElement('div');
    toast.id = 'toast';
    toast.innerHTML = '<span id="toast-msg"></span>';
    document.body.appendChild(toast);
  }

  var progress = document.createElement('div');
  progress.className = 'navigation-progress';
  progress.setAttribute('aria-hidden', 'true');
  document.body.appendChild(progress);

  var prefetched = new Set();
  document.querySelectorAll('a[href]').forEach(function (link) {
    var url;
    try { url = new URL(link.href, window.location.href); } catch (_error) { return; }
    if (url.origin !== window.location.origin || link.hasAttribute('download')) return;
    if (link.pathname === '/logout') return;

    var timer;
    link.addEventListener('mouseenter', function () {
      if (navigator.connection && navigator.connection.saveData) return;
      timer = window.setTimeout(function () {
        var key = url.href;
        if (prefetched.has(key)) return;
        prefetched.add(key);
        var prefetch = document.createElement('link');
        prefetch.rel = 'prefetch';
        prefetch.href = key;
        document.head.appendChild(prefetch);
      }, 65);
    });
    link.addEventListener('mouseleave', function () { window.clearTimeout(timer); });

    link.addEventListener('click', function (event) {
      if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      progress.classList.remove('is-active');
      window.requestAnimationFrame(function () { progress.classList.add('is-active'); });
      link.setAttribute('aria-current', 'page');
    });
  });
}());