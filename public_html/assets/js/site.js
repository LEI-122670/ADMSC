(function () {
  'use strict';

  /* Abertura automática: aproxima o torii do próprio símbolo e atravessa o vão entre os pilares. */
  function initPortal() {
    var root = document.documentElement;
    var portal = document.getElementById('portal');
    if (!portal || !root.classList.contains('portal-on')) return;

    var veil = document.getElementById('portal-veil');
    var symbol = document.getElementById('portal-symbol');
    var HOLD = 1500;
    var DURATION = 1800;
    /* Vão do torii, em frações da imagem do símbolo. */
    var GAP = { x: .762, y: .4015, halfW: .0909, halfH: .1344 };
    var started = false;

    function remember() {
      try { sessionStorage.setItem('admsc-portal', '1'); } catch (err) {}
    }

    function finish() {
      remember();
      root.classList.remove('portal-on');
      portal.remove();
      document.removeEventListener('keydown', onKey);
    }

    function frame(p) {
      var vw = window.innerWidth, vh = window.innerHeight;
      var size = symbol.offsetWidth;
      var offX = (GAP.x - .5) * size, offY = (GAP.y - .5) * size;
      var sEnd = Math.max(vw / (GAP.halfW * 2 * size), vh / (GAP.halfH * 2 * size)) * 1.08;
      var e = p < .5 ? 2 * p * p : 1 - Math.pow(-2 * p + 2, 2) / 2;
      var s = Math.pow(sEnd, e);
      var open = Math.min(1, Math.max(0, (e - .12) / .3));

      symbol.style.transform = 'translate(' + (-offX * e) + 'px,' + (-offY * e) + 'px) scale(' + s + ')';

      var hw = GAP.halfW * open;
      var il = (GAP.x - hw) * 100 + '%', ir = (GAP.x + hw) * 100 + '%';
      var it = (GAP.y - GAP.halfH) * 100 + '%', ib = (GAP.y + GAP.halfH) * 100 + '%';
      symbol.style.clipPath = 'polygon(evenodd,0 0,100% 0,100% 100%,0 100%,0 0,' +
        il + ' ' + it + ',' + ir + ' ' + it + ',' + ir + ' ' + ib + ',' + il + ' ' + ib + ',' + il + ' ' + it + ')';

      var hx = vw / 2 + offX * (1 - e), hy = vh / 2 + offY * (1 - e);
      var l = hx - hw * size * s, r = hx + hw * size * s;
      var t = hy - GAP.halfH * size * s, b = hy + GAP.halfH * size * s;
      veil.style.clipPath = 'polygon(evenodd,0 0,' + vw + 'px 0,' + vw + 'px ' + vh + 'px,0 ' + vh + 'px,0 0,' +
        l + 'px ' + t + 'px,' + r + 'px ' + t + 'px,' + r + 'px ' + b + 'px,' + l + 'px ' + b + 'px,' + l + 'px ' + t + 'px)';
    }

    function start() {
      if (started) return;
      started = true;

      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        portal.style.transition = 'opacity .4s ease';
        portal.style.opacity = '0';
        setTimeout(finish, 420);
        return;
      }

      var t0 = null;
      function tick(now) {
        if (t0 === null) t0 = now;
        var p = Math.min(1, (now - t0) / DURATION);
        frame(p);
        if (p < 1) requestAnimationFrame(tick); else finish();
      }
      requestAnimationFrame(tick);
    }

    function onKey(ev) {
      if (ev.key === 'Escape') finish();
    }

    function schedule() {
      setTimeout(start, HOLD);
    }

    document.addEventListener('keydown', onKey);
    if (document.readyState === 'complete') schedule();
    else window.addEventListener('load', schedule, { once: true });
  }

  /* Modal do percurso: sem JS funciona por :target. */
  /* Pop-ups (<dialog class="modal">). O site é uma só página: carrinho, notícias, modalidades e associação abrem
     em pop-ups. Abre-se com qualquer ligação para "#id-do-pop-up" (ou data-modal-open="id") e também pelo
     endereço (ex.: /#carrinho), para as ligações antigas e partilhadas funcionarem. Sem JavaScript, o CSS (:target)
     mostra o pop-up. */
  function openModal(dialog) {
    if (!dialog || !dialog.showModal) return false;
    document.querySelectorAll('dialog.modal[open]').forEach(function (d) { if (d !== dialog) d.close(); });
    if (!dialog.open) dialog.showModal();
    if (location.hash !== '#' + dialog.id) history.replaceState(null, '', '#' + dialog.id);
    dialog.dispatchEvent(new CustomEvent('modal:open'));
    return true;
  }
  window.admscOpenModal = function (id) { return openModal(document.getElementById(id)); };

  function initModal() {
    function dialogFor(el) {
      var id = el.getAttribute('data-modal-open');
      if (!id) {
        var href = el.getAttribute('href') || '';
        var hash = href.indexOf('#') >= 0 ? href.slice(href.indexOf('#') + 1) : '';
        var samePage = href.charAt(0) === '#' || href.indexOf('/#') === 0 && location.pathname === '/';
        if (!hash || !samePage) return null;
        id = hash;
      }
      var d = document.getElementById(id);
      return d && d.tagName === 'DIALOG' && d.classList.contains('modal') ? d : null;
    }
    document.addEventListener('click', function (ev) {
      var close = ev.target.closest('[data-modal-close]');
      if (close && close.closest('dialog')) {
        ev.preventDefault();
        close.closest('dialog').close();
        // data-modal-close="go": depois de fechar, segue a ligação (ex.: «Inscreve-te» → secção de contactos)
        var to = close.getAttribute('data-modal-close') === 'go' && close.getAttribute('href');
        if (to && to.charAt(0) === '#') {
          var target = document.getElementById(to.slice(1));
          // depois de fechar (o browser devolve o foco a quem abriu o pop-up, o que faria a página saltar para lá)
          if (target && !openModal(target.tagName === 'DIALOG' ? target : null)) {
            setTimeout(function () { target.scrollIntoView({ behavior: 'smooth' }); }, 0);
          }
        }
        return;
      }
      var trigger = ev.target.closest('a[href*="#"], [data-modal-open]');
      if (!trigger) return;
      var dialog = dialogFor(trigger);
      if (dialog && openModal(dialog)) ev.preventDefault();
    });
    document.querySelectorAll('dialog.modal').forEach(function (dialog) {
      dialog.addEventListener('click', function (ev) {
        if (ev.target === dialog) dialog.close();       // clique fora do conteúdo
      });
      dialog.addEventListener('close', function () {
        if (location.hash === '#' + dialog.id) history.replaceState(null, '', location.pathname + location.search);
      });
    });
    function fromHash() {
      var id = decodeURIComponent(location.hash.slice(1));
      var d = id && document.getElementById(id);
      if (d && d.tagName === 'DIALOG' && d.classList.contains('modal')) openModal(d);
    }
    fromHash();
    window.addEventListener('hashchange', fromHash);
  }

  function initMobileNav() {
    document.querySelectorAll('.mobile-nav').forEach(function (nav) {
      nav.addEventListener('toggle', function () {
        document.documentElement.classList.toggle('menu-open', nav.open);
      });
      nav.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () { nav.open = false; });
      });
      document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') nav.open = false;
      });
    });
  }

  /* Só contacta o Google depois do clique do visitante. */
  function initMap() {
    document.querySelectorAll('[data-map]').forEach(function (map) {
      var load = map.querySelector('[data-map-load]');
      if (!load) return;
      load.addEventListener('click', function (ev) {
        ev.preventDefault();
        var frame = document.createElement('iframe');
        frame.title = 'Mapa: ' + map.dataset.address;
        frame.loading = 'lazy';
        frame.referrerPolicy = 'no-referrer';
        frame.src = 'https://www.google.com/maps?q=' + encodeURIComponent(map.dataset.address) + '&output=embed';
        map.replaceChildren(frame);
      });
    });
  }

  /* Os textos aparecem ao chegar à secção; o pergaminho abre e fecha com o scroll. */
  function initAcademy() {
    var section = document.querySelector('[data-academy]');
    if (!section || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    if ('IntersectionObserver' in window) {
      section.classList.add('is-waiting');
      var seen = new IntersectionObserver(function (entries) {
        if (!entries[0].isIntersecting) return;
        section.classList.remove('is-waiting');
        seen.disconnect();
      }, { threshold: 0.15 });
      seen.observe(section);
    }

    var scroll = section.querySelector('[data-scroll]');
    var sheet = section.querySelector('[data-scroll-sheet]');
    if (!scroll || !sheet) return;

    var current = 0, frame = 0, forced = false;
    function target() {
      if (forced) return 1;
      var top = scroll.getBoundingClientRect().top;
      var start = window.innerHeight * 0.88;
      var end = Math.max(96, window.innerHeight - scroll.offsetHeight - 32);
      return Math.min(1, Math.max(0, (start - top) / (start - end)));
    }
    function paint() {
      scroll.style.setProperty('--p', current.toFixed(4));
      scroll.style.setProperty('--up', ((current - 1) * sheet.offsetHeight).toFixed(1) + 'px');
    }
    function step() {
      var goal = target();
      current += (goal - current) * 0.16;
      if (Math.abs(goal - current) < 0.002) {
        current = goal;
        frame = 0;
      } else {
        frame = requestAnimationFrame(step);
      }
      paint();
    }
    function schedule() { if (!frame) frame = requestAnimationFrame(step); }

    current = target();
    paint();
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', function () { paint(); schedule(); });
    /* Com teclado, abre ao chegar ao botão do mapa. */
    scroll.addEventListener('focusin', function () { forced = true; schedule(); });
  }

  /* Transparente no topo; fundo translúcido e borda assim que há scroll. */
  function initHeader() {
    var header = document.querySelector('.site-header');
    if (!header) return;
    document.documentElement.classList.add('js-header');
    var update = function () {
      header.classList.toggle('is-scrolled', window.scrollY > 8);
    };
    window.addEventListener('scroll', update, { passive: true });
    update();
  }

  /* Roda os destaques; o tempo de cada um é a animação da barra (definida no CSS). */
  function initHighlights() {
    var root = document.querySelector('.highlights');
    if (!root || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var slides = Array.prototype.slice.call(root.querySelectorAll('.highlight'));
    if (slides.length < 2) return;

    var nav = document.createElement('div');
    nav.className = 'highlights__nav';
    var buttons = slides.map(function (slide, i) {
      var button = document.createElement('button');
      button.type = 'button';
      button.textContent = slide.querySelector('.num').textContent;
      button.setAttribute('aria-label', 'Destaque ' + (i + 1) + ': ' + slide.querySelector('h3').textContent);
      var bar = document.createElement('span');
      bar.className = 'highlights__bar';
      button.appendChild(bar);
      button.addEventListener('click', function () { show(i); });
      nav.appendChild(button);
      return button;
    });
    root.appendChild(nav);
    root.classList.add('is-rotating');

    var current = -1;
    function show(next) {
      if (next === current) return;
      slides.forEach(function (slide) { slide.classList.remove('is-leaving'); });
      if (current >= 0) {
        slides[current].classList.remove('is-active');
        slides[current].classList.add('is-leaving');
        buttons[current].removeAttribute('aria-current');
      }
      slides[next].classList.add('is-active');
      buttons[next].setAttribute('aria-current', 'true');
      current = next;
    }
    show(0);

    nav.addEventListener('animationend', function (ev) {
      if (ev.animationName === 'highlight-fill') show((current + 1) % slides.length);
    });
  }

  /* Sobre Nós: um único relógio para todas as fotos e valores, que trocam ao mesmo tempo.
     Elementos com o mesmo data-rotator partilham o índice (ex.: o valor e a sua foto). */
  function initRotators() {
    var INTERVAL = 6000;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var groups = {};
    document.querySelectorAll('[data-rotator]').forEach(function (el) {
      var slides = Array.prototype.slice.call(el.querySelectorAll('[data-slide]'));
      if (slides.length < 2) return;
      var name = el.getAttribute('data-rotator');
      var group = groups[name] = groups[name] || { index: 0, size: 0, parts: [] };
      group.size = Math.max(group.size, slides.length);
      group.parts.push({ el: el, slides: slides });
    });
    var names = Object.keys(groups);
    if (!names.length) return;

    function show(group, next) {
      group.parts.forEach(function (part) {
        var len = part.slides.length, from = group.index % len, to = next % len;
        part.slides.forEach(function (slide, i) {
          slide.classList.toggle('is-leaving', i === from && from !== to);
          slide.classList.toggle('is-active', i === to);
        });
      });
      group.index = next;
    }

    names.forEach(function (name) {
      var group = groups[name];
      /* Textos com data-overlay passam para cima da foto do mesmo grupo (sem JS ficam em lista ao lado). */
      group.parts.forEach(function (part) {
        if (!part.el.hasAttribute('data-overlay')) return;
        var media = group.parts.filter(function (other) { return other !== part; })[0];
        if (!media) return;
        media.el.appendChild(part.el);
        part.el.classList.add('is-rotating');
      });
      show(group, 0);
    });
    setInterval(function () {
      names.forEach(function (name) { var g = groups[name]; show(g, (g.index + 1) % g.size); });
    }, INTERVAL);
  }

  /* O cinto começa desapertado e aperta ao passar o rato. Sem rato (ou ecrã estreito), quando entra no ecrã. */
  function initBelt() {
    var belt = document.querySelector('[data-belt]');
    if (!belt || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    belt.classList.add('is-loose');
    var tie = function () {
      if (!belt.classList.contains('is-loose')) return;
      belt.classList.remove('is-loose');
      belt.dispatchEvent(new CustomEvent('belt:tie'));
    };

    belt.addEventListener('pointerenter', function (ev) { if (ev.pointerType === 'mouse') tie(); });
    belt.addEventListener('focusin', tie);

    var usesHover = window.matchMedia('(hover: hover) and (pointer: fine) and (min-width: 1280px)').matches;
    if (usesHover) return;
    if (!('IntersectionObserver' in window)) { tie(); return; }
    var seen = new IntersectionObserver(function (entries) {
      if (!entries[0].isIntersecting) return;
      tie();
      seen.disconnect();
    }, { threshold: 0.5 });
    seen.observe(belt.querySelector('.belt__stage'));
  }

  /* Cinto 3D: o ficheiro (Three.js) só é descarregado quando a secção se aproxima. Sem WebGL 2 fica o SVG. */
  function initCinto3d() {
    var belt = document.querySelector('[data-cinto3d-src]');
    if (!belt || !('IntersectionObserver' in window) || !('WebGL2RenderingContext' in window)) return;
    var io = new IntersectionObserver(function (entries) {
      if (!entries[0].isIntersecting) return;
      io.disconnect();
      var s = document.createElement('script');
      s.type = 'module';
      s.src = belt.getAttribute('data-cinto3d-src');
      s.onerror = function () { document.documentElement.classList.remove('gl3d'); };   // volta o cinto em SVG
      document.head.appendChild(s);
    }, { rootMargin: '800px 0px' });
    io.observe(belt);
  }

  /* Estandarte 3D do hero (parado, sem vento). O 3D (Three.js, partilhado com o cinto) só é descarregado depois
     de a página carregar, quando o browser está livre, e aparece com um fade quando as texturas chegam.
     O PNG do pendão antigo fica escondido; só aparece sem WebGL 2, com «poupar dados» ou se o 3D falhar. */
  function initEstandarte() {
    var flag = document.querySelector('[data-estandarte3d][data-src]');
    // a decisão (WebGL 2, sem «poupar dados») é tomada no <head>: classe flag3d
    if (!flag || !document.documentElement.classList.contains('flag3d')) return;
    function start() {
      var s = document.createElement('script');
      s.type = 'module';
      s.src = flag.getAttribute('data-src');
      s.onerror = function () { document.documentElement.classList.remove('flag3d'); };   // volta o PNG
      document.head.appendChild(s);
    }
    function idle() { if ('requestIdleCallback' in window) requestIdleCallback(start, { timeout: 600 }); else setTimeout(start, 100); }
    if (document.readyState === 'complete') idle(); else window.addEventListener('load', idle);
  }

  /* Senseis: passar o rato (ou o foco) num nome mostra o sensei no palco; ao sair, volta ao fixado (ou ao palco
     vazio) ao fim de 300 ms. Se o rato passar da árvore para o palco antes disso, a pré-visualização mantém-se
     (para chegar ao «Descobrir mais»). Clicar fixa; voltar a clicar (ou Esc) solta. No tátil, tocar = fixar.
     Sem JS, o palco mostra o primeiro sensei. */
  function initSenseis() {
    var root = document.querySelector('[data-senseis]');
    if (!root) return;
    var items = Array.prototype.slice.call(root.querySelectorAll('[data-i]'));
    var cards = Array.prototype.slice.call(root.querySelectorAll('[data-card]'));
    var stage = root.querySelector('[data-stage]');
    var empty = root.querySelector('[data-stage-empty]');
    if (!items.length || !stage || !empty) return;
    var reduce = matchMedia('(prefers-reduced-motion: reduce)');
    var narrow = matchMedia('(max-width: 979px)');
    var hov = null, pin = null, timer = 0, shown, inStage = false, focusStage = false, pointer = 'mouse';

    function cardOf(i) { return cards.filter(function (c) { return +c.getAttribute('data-card') === i; })[0]; }
    function render() {
      var cur = hov !== null ? hov : pin;
      items.forEach(function (b) {
        var i = +b.getAttribute('data-i');
        b.classList.toggle('on', i === cur);
        b.classList.toggle('pin', i === pin);
        b.setAttribute('aria-pressed', i === pin ? 'true' : 'false');
      });
      cards.forEach(function (c) { c.querySelector('[data-pinned]').hidden = +c.getAttribute('data-card') !== pin; });
      if (cur === shown) return;                       // só volta a desenhar o palco se o sensei mudar
      shown = cur;
      var show = cur === null ? empty : cardOf(cur);
      cards.forEach(function (c) { c.hidden = c !== show; });
      empty.hidden = show !== empty;
      show.classList.remove('is-in');
      if (!reduce.matches) { void show.offsetWidth; show.classList.add('is-in'); }
    }
    function preview(i) { clearTimeout(timer); hov = i; render(); }
    function leave() {
      clearTimeout(timer);
      timer = setTimeout(function () {
        if (inStage || focusStage) return;             // a «ponte»: o rato (ou o foco) está no palco
        hov = null; render();
      }, 300);
    }

    items.forEach(function (b) {
      var i = +b.getAttribute('data-i');
      b.addEventListener('pointerdown', function (ev) { pointer = ev.pointerType; });
      b.addEventListener('pointerenter', function (ev) { if (ev.pointerType === 'mouse') preview(i); });
      b.addEventListener('pointerleave', function (ev) { if (ev.pointerType === 'mouse') leave(); });
      b.addEventListener('focus', function () { if (b.matches(':focus-visible')) preview(i); });
      b.addEventListener('blur', leave);
      b.addEventListener('click', function () {
        clearTimeout(timer);
        pin = pin === i ? null : i;
        hov = pointer === 'mouse' && b.matches(':hover') ? i : null;
        render();
        pointer = 'mouse';
        if (pin !== null && narrow.matches) stage.scrollIntoView({ behavior: reduce.matches ? 'auto' : 'smooth', block: 'start' });
      });
    });
    stage.addEventListener('pointerenter', function (ev) { if (ev.pointerType === 'mouse' && hov !== null) { inStage = true; clearTimeout(timer); } });
    stage.addEventListener('pointerleave', function (ev) { if (ev.pointerType !== 'mouse' || !inStage) return; inStage = false; leave(); });
    stage.addEventListener('focusin', function () { if (hov !== null) { focusStage = true; clearTimeout(timer); } });
    stage.addEventListener('focusout', function (ev) { if (stage.contains(ev.relatedTarget)) return; if (focusStage) { focusStage = false; leave(); } });
    document.addEventListener('keydown', function (ev) {
      if (ev.key !== 'Escape' || pin === null || document.querySelector('dialog[open]')) return;
      pin = null; hov = null; render();
    });

    render();                                          // com JS começa vazio (先生 + dica)

    // Pré-carrega a foto do primeiro sensei quando a secção se aproxima.
    var firstImg = cards[0] && cards[0].querySelector('img');
    if (firstImg && 'IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) {
        if (!entries[0].isIntersecting) return;
        io.disconnect();
        new Image().src = firstImg.currentSrc || firstImg.src;
      }, { rootMargin: '600px 0px' });
      io.observe(root);
    }
  }

  initPortal();
  initHeader();
  initBelt();
  initCinto3d();
  initEstandarte();
  initSenseis();
  initHighlights();
  initModal();
  initMobileNav();
  initMap();
  initAcademy();

  /* Calendário: muda de mês sem recarregar a página (sem JS, as setas recarregam). */
  function initCalendar() {
    var section = document.getElementById('calendario');
    if (!section || !window.fetch || !window.DOMParser || !window.history.replaceState) return;
    var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    var busy = false;

    section.addEventListener('click', function (event) {
      var link = event.target.closest('[data-cal-dir]');
      if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      if (busy) return;
      busy = true;
      var url = link.href;
      var dir = Number(link.getAttribute('data-cal-dir'));
      var grid = section.querySelector('.cal');

      var leaving = reduce ? Promise.resolve() : new Promise(function (resolve) {
        grid.classList.add(dir > 0 ? 'cal--out-next' : 'cal--out-prev');
        setTimeout(resolve, 180);
      });

      Promise.all([
        fetch(url, { credentials: 'same-origin' }).then(function (r) {
          if (!r.ok) throw new Error(r.status);
          return r.text();
        }),
        leaving
      ]).then(function (res) {
        var doc = new DOMParser().parseFromString(res[0], 'text/html');
        var nextGrid = doc.querySelector('#calendario .cal');
        var nextNav = doc.querySelectorAll('#calendario [data-cal-dir]');
        var nextLabel = doc.querySelector('#calendario .calendar__nav span');
        if (!nextGrid || nextNav.length !== 2 || !nextLabel) throw new Error('markup');

        grid.innerHTML = nextGrid.innerHTML;
        section.querySelectorAll('[data-cal-dir]').forEach(function (a, i) { a.href = nextNav[i].getAttribute('href'); });
        section.querySelector('.calendar__nav span').textContent = nextLabel.textContent;
        history.replaceState(null, '', url);

        if (!reduce) {
          grid.classList.remove('cal--out-next', 'cal--out-prev');
          grid.classList.add(dir > 0 ? 'cal--in-next' : 'cal--in-prev');
          void grid.offsetWidth;
          grid.classList.remove('cal--in-next', 'cal--in-prev');
        }
        busy = false;
      }).catch(function () {
        location.href = url;
      });
    });
  }

  /* Formulário de contacto: envia sem recarregar e mostra os erros junto de cada campo.
     Sem JavaScript, o envio normal também funciona (a página volta com os erros ou com a confirmação). */
  function initContactForm() {
    var form = document.querySelector('[data-contact]');
    if (!form || !window.fetch || !window.FormData) return;
    var status = form.querySelector('[data-contact-status]');
    var button = form.querySelector('button[type=submit]');
    var idle = status.innerHTML;

    // Depois de um envio sem JavaScript, tira ?contacto=enviado do endereço (recarregar não repete a mensagem).
    if (/[?&]contacto=/.test(location.search)) history.replaceState(null, '', location.pathname + location.hash);

    function note(kind, text) {
      status.textContent = '';
      var span = document.createElement('span');
      span.className = kind === 'ok' ? 'form-ok' : 'form-bad';
      span.textContent = text;
      status.appendChild(span);
    }
    function clearErrors() {
      form.querySelectorAll('.fld__err').forEach(function (el) { el.remove(); });
      form.querySelectorAll('[aria-invalid]').forEach(function (el) {
        el.removeAttribute('aria-invalid');
        el.removeAttribute('aria-describedby');
      });
    }
    function showErrors(errors) {
      var first = null;
      Object.keys(errors).forEach(function (name) {
        if (name === '_form') return;
        var input = form.elements[name];
        if (!input) return;
        var msg = document.createElement('span');
        msg.className = 'fld__err';
        msg.id = 'cf-err-' + name;
        msg.textContent = errors[name];
        input.setAttribute('aria-invalid', 'true');
        input.setAttribute('aria-describedby', msg.id);
        (input.type === 'checkbox' ? input.closest('.consent').parentNode : input.closest('.fld')).appendChild(msg);
        if (!first) first = input;
      });
      return first;
    }

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (form.classList.contains('is-sending')) return;
      form.classList.add('is-sending');
      button.disabled = true;
      status.textContent = 'A enviar…';
      clearErrors();

      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res.token) form.elements._token.value = res.token;
          if (res.ok) {
            form.reset();
            note('ok', 'Mensagem enviada. Obrigado! Vamos responder-te em breve.');
            return;
          }
          var first = showErrors(res.errors || {});
          note('bad', (res.errors && res.errors._form) || 'Revê os campos assinalados.');
          if (first) first.focus();
        })
        .catch(function () {
          note('bad', 'Não foi possível enviar. Verifica a ligação e tenta outra vez.');
        })
        .then(function () {
          form.classList.remove('is-sending');
          button.disabled = false;
        });
    });

    // Ao corrigir um campo, tira-lhe o aviso.
    form.addEventListener('input', function (ev) {
      var el = ev.target;
      if (el.getAttribute('aria-invalid') !== 'true') return;
      var msg = document.getElementById(el.getAttribute('aria-describedby'));
      if (msg) msg.remove();
      el.removeAttribute('aria-invalid');
      el.removeAttribute('aria-describedby');
      if (!form.querySelector('[aria-invalid]')) status.innerHTML = idle;
    });
  }

  /* Contadores do carrinho (cabeçalho e montra). */
  function setCartCount(n) {
    document.querySelectorAll('[data-cart-count], .cart__count').forEach(function (el) { el.textContent = n; });
    var link = document.querySelector('.site-header .cart');
    if (link) link.setAttribute('aria-label', 'Carrinho, ' + n + ' artigos');
  }

  function postForm(url, data) {
    return fetch(url, { method: 'POST', body: data, headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); });
  }

  /* Loja (página inicial): sem produto escolhido, alternam as fotos de atletas (com uma barra de progresso);
     ao escolher um produto aparecem a foto, o preço e os tamanhos. Escolher outra vez o mesmo volta ao início. */
  function initStore() {
    var root = document.querySelector('[data-store]');
    if (!root) return;
    var products = [];
    try { products = JSON.parse(root.querySelector('[data-store-data]').textContent) || []; } catch (e) { products = []; }
    var slides = Array.prototype.slice.call(root.querySelectorAll('.store__slide'));
    var slidesBox = root.querySelector('[data-store-slides]');
    var bar = root.querySelector('.store__progress');
    var num = root.querySelector('[data-store-num]');
    var photo = root.querySelector('[data-store-photo]');
    var noPhoto = root.querySelector('[data-store-nophoto]');
    var intro = root.querySelector('[data-store-intro]');
    var form = root.querySelector('[data-store-form]');
    var sizes = root.querySelector('[data-store-sizes]');
    var msg = root.querySelector('[data-store-msg]');
    var picks = Array.prototype.slice.call(root.querySelectorAll('[data-store-pick]'));
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var MS = 5000, slide = 0, timer = 0, current = -1, visible = false;

    function restartBar() {
      bar.classList.remove('is-running');
      void bar.offsetWidth;
      bar.classList.add('is-running');
    }
    function rotate() {
      clearTimeout(timer);
      if (reduce || slides.length < 2 || current !== -1 || !visible) { bar.classList.remove('is-running'); return; }
      restartBar();
      timer = setTimeout(function () {
        slides[slide].classList.remove('is-on');
        slide = (slide + 1) % slides.length;
        slides[slide].classList.add('is-on');
        rotate();
      }, MS);
    }
    root.style.setProperty('--store-ms', MS + 'ms');
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) { visible = entries[0].isIntersecting; rotate(); }, { threshold: 0.25 }).observe(root);
    } else { visible = true; rotate(); }

    function show(i) {
      current = i;
      picks.forEach(function (a, k) { a.setAttribute('aria-pressed', String(k === i)); });
      msg.textContent = '';
      if (i === -1) {
        num.textContent = '';
        photo.hidden = true; noPhoto.hidden = true; slidesBox.hidden = false;
        form.hidden = true; intro.hidden = false;
        rotate();
        return;
      }
      var p = products[i];
      clearTimeout(timer); bar.classList.remove('is-running');
      num.textContent = (i + 1 < 10 ? '0' : '') + (i + 1);
      slidesBox.hidden = true;
      if (p.image) { photo.src = p.image; photo.alt = p.name; photo.hidden = false; noPhoto.hidden = true; }
      else { photo.hidden = true; noPhoto.hidden = false; }
      root.querySelector('[data-store-name]').textContent = p.name;
      root.querySelector('[data-store-price]').textContent = p.price;
      var was = root.querySelector('[data-store-was]');
      was.textContent = p.was || '';
      was.hidden = !p.was;
      sizes.textContent = '';
      var available = p.variants.filter(function (v) { return v.stock > 0; });
      p.variants.forEach(function (v) {
        var label = document.createElement('label');
        label.className = 'store__size';
        var input = document.createElement('input');
        input.type = 'radio'; input.name = 'variante'; input.value = v.id;
        input.disabled = v.stock <= 0;
        if (available.length === 1 && v.stock > 0) input.checked = true;   // um só tamanho disponível: já escolhido
        var span = document.createElement('span');
        span.textContent = v.label;
        if (v.stock <= 0) label.title = 'Esgotado';
        label.appendChild(input); label.appendChild(span);
        sizes.appendChild(label);
      });
      var add = form.querySelector('.store__add');
      add.disabled = available.length === 0;
      add.textContent = available.length === 0 ? 'Esgotado' : 'Adicionar ao carrinho';
      intro.hidden = true; form.hidden = false;
    }

    picks.forEach(function (a, i) {
      a.addEventListener('click', function (ev) {
        ev.preventDefault();
        show(current === i ? -1 : i);
      });
    });

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (!form.querySelector('input[name=variante]:checked')) { msg.textContent = 'Escolhe um tamanho.'; return; }
      var add = form.querySelector('.store__add');
      add.disabled = true;
      msg.textContent = 'A adicionar…';
      postForm(form.action, new FormData(form)).then(function (res) {
        setCartCount(res.count);
        msg.textContent = '';
        if (res.ok) {
          msg.appendChild(document.createTextNode((res.error ? res.error + ' ' : 'Adicionado ao carrinho. ')));
          var link = document.createElement('a');
          link.href = '#carrinho'; link.textContent = 'Ver carrinho';
          msg.appendChild(link);
        } else {
          msg.textContent = res.error || 'Não foi possível adicionar. Tenta outra vez.';
        }
      }).catch(function () {
        msg.textContent = 'Não foi possível adicionar. Verifica a ligação e tenta outra vez.';
      }).then(function () { add.disabled = false; });
    });
  }

  /* Carrinho (pop-up #carrinho): o conteúdo vem do servidor (/carrinho/conteudo) quando o pop-up abre e depois de
     cada alteração. A quantidade muda logo que se escolhe (sem JavaScript há o botão «Atualizar»). */
  function initCart() {
    var dialog = document.getElementById('carrinho');
    var body = dialog && dialog.querySelector('[data-cart-body]');
    if (!body) return;
    function refresh() {
      return fetch('/carrinho/conteudo', { credentials: 'same-origin', headers: { Accept: 'text/html' } })
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
        .then(function (html) {
          body.innerHTML = html;
          var n = 0;
          body.querySelectorAll('.cart-line select').forEach(function (s) { n += +s.value; });
          setCartCount(n);
        })
        .catch(function () {});
    }
    dialog.addEventListener('modal:open', refresh);
    function send(form, qty) {
      var data = new FormData(form);
      data.set('quantidade', qty);
      form.querySelectorAll('select,button').forEach(function (el) { el.disabled = true; });
      postForm(form.action, data).then(function (res) { setCartCount(res.count); return refresh(); }, function () {
        form.querySelectorAll('select,button').forEach(function (el) { el.disabled = false; });
        form.submit();                                   // sem resposta em JSON: envio normal
      });
    }
    body.addEventListener('change', function (ev) {
      var form = ev.target.closest('[data-cart-qty]');
      if (form && ev.target.tagName === 'SELECT') send(form, ev.target.value);
    });
    body.addEventListener('submit', function (ev) {
      var form = ev.target.closest('[data-cart-qty]');
      if (!form) return;
      ev.preventDefault();
      send(form, ev.submitter && ev.submitter.value === '0' ? '0' : form.querySelector('select').value);
    });
  }

  /* Conta de cliente (pop-ups #conta e #nova-password): os formulários enviam sem recarregar e mostram os erros
     junto de cada campo; depois de entrar, sair, repor a password ou apagar a conta, a página recarrega. */
  function initAccount() {
    function field(form, key) {
      return form.querySelector('[data-field="' + key + '"]') || form.elements[key];
    }
    function clear(form) {
      form.querySelectorAll('.fld__err').forEach(function (el) { el.remove(); });
      form.querySelectorAll('[aria-invalid]').forEach(function (el) { el.removeAttribute('aria-invalid'); el.removeAttribute('aria-describedby'); });
    }
    function say(form, kind, text) {
      var status = form.querySelector('[data-account-status]');
      if (!status) return;
      status.textContent = '';
      if (!text) return;
      var span = document.createElement('span');
      span.className = kind === 'ok' ? 'form-ok' : 'form-bad';
      span.textContent = text;
      status.appendChild(span);
    }
    document.addEventListener('submit', function (ev) {
      var form = ev.target.closest('form[data-account]');
      if (!form) return;
      ev.preventDefault();
      if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) return;
      var button = form.querySelector('button[type=submit]');
      clear(form);
      say(form, '', '');
      if (button) button.disabled = true;
      postForm(form.action, new FormData(form)).then(function (res) {
        if (res.reload) {
          history.replaceState(null, '', res.go || '/#conta');
          location.reload();
          return;
        }
        var first = null;
        Object.keys(res.errors || {}).forEach(function (key, i) {
          if (key === '_form') return;
          var input = field(form, key);
          if (!input) return;
          var msg = document.createElement('span');
          msg.className = 'fld__err';
          msg.id = 'acc-err-' + key + '-' + i;
          msg.textContent = res.errors[key];
          input.setAttribute('aria-invalid', 'true');
          input.setAttribute('aria-describedby', msg.id);
          (input.type === 'checkbox' ? input.closest('.consent').parentNode : input.closest('.fld')).appendChild(msg);
          if (!first) first = input;
        });
        if (res.ok) {
          say(form, 'ok', res.message || 'Feito.');
          if (form.action.indexOf('/conta/registar') >= 0 || form.action.indexOf('/conta/recuperar') >= 0 || form.action.indexOf('/conta/password') >= 0) form.reset();
        } else {
          say(form, 'bad', (res.errors && res.errors._form) || (first ? 'Revê os campos assinalados.' : 'Não foi possível concluir. Tenta outra vez.'));
          if (first) first.focus();
        }
      }).catch(function () {
        say(form, 'bad', 'Não foi possível concluir. Verifica a ligação e tenta outra vez.');
      }).then(function () { if (button) button.disabled = false; });
    });
  }

  initRotators();
  initCalendar();
  initContactForm();
  initStore();
  initCart();
  initAccount();
})();
