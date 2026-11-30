/**
 * Slider Responsivo - front
 *
 * Sin dependencias. Admite varios sliders en la misma página. La imagen de móvil/escritorio
 * la elige el navegador (<picture>), así que no se descarga la que no toca.
 *
 * Eventos (en el elemento .slider-responsivo):
 *   sliderResponsivo.ready, sliderResponsivo.change (detail.index)
 */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function Slider(root) {
    this.root = root;
    this.track = root.querySelector('.sr-track');
    this.slides = Array.prototype.slice.call(root.querySelectorAll('.sr-slide'));
    this.dots = Array.prototype.slice.call(root.querySelectorAll('.sr-dot'));
    this.total = this.slides.length;
    this.index = 0;
    this.timer = null;
    this.userPaused = false;
    this.hover = false;
    this.focus = false;
    this.visible = true;

    var cfg = {};
    try {
      cfg = JSON.parse(root.getAttribute('data-sr') || '{}');
    } catch (e) {
      cfg = {};
    }
    this.effect = cfg.effect || 'slide';
    this.autoplay = !!cfg.autoplay && this.total > 1 && !reduceMotion;
    this.speed = Math.max(1000, parseInt(cfg.speed, 10) || 5000);
    this.pauseOnHover = cfg.pause !== 0;
    this.rtl = window.getComputedStyle(root).direction === 'rtl';

    if (this.total > 1) {
      this.bind();
    }
    root.classList.add('is-ready');
    this.emit('ready', {});
    this.schedule();
  }

  Slider.prototype.emit = function (name, detail) {
    var ev;
    try {
      ev = new CustomEvent('sliderResponsivo.' + name, { bubbles: true, detail: detail });
    } catch (e) {
      ev = document.createEvent('CustomEvent');
      ev.initCustomEvent('sliderResponsivo.' + name, true, false, detail);
    }
    this.root.dispatchEvent(ev);
  };

  Slider.prototype.go = function (i, fromUser) {
    if (this.total < 2) {
      return;
    }
    i = (i % this.total + this.total) % this.total;
    this.index = i;

    if (this.effect === 'slide') {
      this.track.style.transform = 'translateX(' + (this.rtl ? '' : '-') + (i * 100) + '%)';
    }
    this.slides.forEach(function (slide, n) {
      var active = n === i;
      slide.classList.toggle('is-active', active);
      if (active) {
        slide.removeAttribute('aria-hidden');
      } else {
        slide.setAttribute('aria-hidden', 'true');
      }
      var link = slide.querySelector('.sr-link');
      if (link) {
        if (active) {
          link.removeAttribute('tabindex');
        } else {
          link.setAttribute('tabindex', '-1');
        }
      }
      // si el navegador no ha cargado aún la imagen perezosa de la siguiente, que la cargue
      if (n === (i + 1) % this.total) {
        var img = slide.querySelector('img[loading="lazy"]');
        if (img) {
          img.loading = 'eager';
        }
      }
    }, this);
    this.dots.forEach(function (dot, n) {
      dot.classList.toggle('is-active', n === i);
      if (n === i) {
        dot.setAttribute('aria-current', 'true');
      } else {
        dot.removeAttribute('aria-current');
      }
    });
    if (fromUser && this.live) {
      this.live.textContent = (i + 1) + ' / ' + this.total;
    }
    this.emit('change', { index: i });
    this.schedule();
  };

  Slider.prototype.next = function (fromUser) { this.go(this.index + 1, fromUser); };
  Slider.prototype.prev = function (fromUser) { this.go(this.index - 1, fromUser); };

  Slider.prototype.running = function () {
    return this.autoplay && !this.userPaused && this.visible
      && !(this.pauseOnHover && this.hover) && !this.focus && !document.hidden;
  };

  Slider.prototype.schedule = function () {
    var self = this;
    clearTimeout(this.timer);
    this.timer = null;
    if (this.running()) {
      this.timer = setTimeout(function () { self.next(false); }, this.speed);
    }
  };

  Slider.prototype.bind = function () {
    var self = this;
    var root = this.root;

    // región para lectores de pantalla
    this.live = document.createElement('div');
    this.live.className = 'sr-live';
    this.live.setAttribute('aria-live', 'polite');
    root.appendChild(this.live);

    var prev = root.querySelector('.sr-prev');
    var next = root.querySelector('.sr-next');
    if (prev) {
      prev.addEventListener('click', function () { self.prev(true); });
    }
    if (next) {
      next.addEventListener('click', function () { self.next(true); });
    }
    this.dots.forEach(function (dot, n) {
      dot.addEventListener('click', function () { self.go(n, true); });
    });

    var toggle = root.querySelector('.sr-toggle');
    if (toggle) {
      toggle.addEventListener('click', function () {
        self.userPaused = !self.userPaused;
        root.classList.toggle('is-paused', self.userPaused);
        toggle.setAttribute('aria-label', toggle.getAttribute(self.userPaused ? 'data-label-play' : 'data-label-pause'));
        self.schedule();
      });
    }

    root.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
        var forward = (e.key === 'ArrowRight') !== self.rtl;
        e.preventDefault();
        if (forward) {
          self.next(true);
        } else {
          self.prev(true);
        }
      }
    });

    root.addEventListener('mouseenter', function () { self.hover = true; self.schedule(); });
    root.addEventListener('mouseleave', function () { self.hover = false; self.schedule(); });
    root.addEventListener('focusin', function () { self.focus = true; self.schedule(); });
    root.addEventListener('focusout', function (e) {
      if (!root.contains(e.relatedTarget)) {
        self.focus = false;
        self.schedule();
      }
    });
    document.addEventListener('visibilitychange', function () { self.schedule(); });

    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        self.visible = entries[0].isIntersecting;
        self.schedule();
      }, { threshold: 0.25 }).observe(root);
    }

    this.bindSwipe();
  };

  /** Deslizar con el dedo o arrastrar con el ratón (sin romper los clics en los enlaces) */
  Slider.prototype.bindSwipe = function () {
    var self = this;
    var track = this.track;
    var startX = 0;
    var startY = 0;
    var dx = 0;
    var active = false;
    var moved = false;
    var width = 1;

    function down(x, y) {
      active = true;
      moved = false;
      startX = x;
      startY = y;
      dx = 0;
      width = track.offsetWidth || 1;
    }
    function move(x, y, e) {
      if (!active) {
        return;
      }
      dx = x - startX;
      var dy = y - startY;
      if (!moved && Math.abs(dx) > 8 && Math.abs(dx) > Math.abs(dy)) {
        moved = true;
        if (self.effect === 'slide') {
          track.classList.add('is-dragging');
        }
      }
      if (moved) {
        if (e && e.cancelable) {
          e.preventDefault();
        }
        if (self.effect === 'slide') {
          var base = -self.index * 100 * (self.rtl ? -1 : 1);
          track.style.transform = 'translateX(calc(' + base + '% + ' + dx + 'px))';
        }
      }
    }
    function up() {
      if (!active) {
        return;
      }
      active = false;
      track.classList.remove('is-dragging');
      if (moved && Math.abs(dx) > Math.min(80, width * 0.12)) {
        var forward = (dx < 0) !== self.rtl;
        if (forward) {
          self.next(true);
        } else {
          self.prev(true);
        }
      } else if (moved) {
        self.go(self.index, false); // vuelve a su sitio
      }
    }

    // tacto
    track.addEventListener('touchstart', function (e) {
      var t = e.touches[0];
      down(t.clientX, t.clientY);
    }, { passive: true });
    track.addEventListener('touchmove', function (e) {
      var t = e.touches[0];
      move(t.clientX, t.clientY, e);
    }, { passive: false });
    track.addEventListener('touchend', up);
    track.addEventListener('touchcancel', up);

    // ratón
    track.addEventListener('mousedown', function (e) {
      if (e.button !== 0) {
        return;
      }
      down(e.clientX, e.clientY);
    });
    window.addEventListener('mousemove', function (e) { move(e.clientX, e.clientY, null); });
    window.addEventListener('mouseup', up);

    // tras arrastrar no se sigue el enlace
    track.addEventListener('click', function (e) {
      if (moved) {
        e.preventDefault();
        e.stopPropagation();
        moved = false;
      }
    }, true);
    track.addEventListener('dragstart', function (e) { e.preventDefault(); });
  };

  function init(scope) {
    var list = (scope || document).querySelectorAll('.slider-responsivo:not([data-sr-init])');
    Array.prototype.forEach.call(list, function (root) {
      root.setAttribute('data-sr-init', '1');
      root.sliderResponsivo = new Slider(root);
    });
  }

  window.SliderResponsivo = { init: init };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { init(); });
  } else {
    init();
  }
})();
