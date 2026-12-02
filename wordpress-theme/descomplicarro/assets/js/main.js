/**
 * DESCOMPLICARRO — Home
 * JavaScript puro, sem dependências. Responsável pelo comportamento do
 * menu de navegação responsivo (incl. submenus), da busca geral e de um
 * pequeno ajuste de acessibilidade na página Vagas & Currículos.
 */
(function () {
  'use strict';

  /* ==========================================================================
     ALTURA REAL DO CABEÇALHO — compensação dinâmica de âncoras
     Mede .site-header (que muda de altura entre mobile/desktop e conforme o
     conteúdo real da marca) e grava em --dc-header-height, a variável que
     style.css usa em "scroll-padding-top" (seção 30) — assim o deslocamento
     nunca depende de um valor fixo adivinhado. Recalcula ao carregar, ao
     redimensionar (debounced) e quando as fontes da marca terminam de
     carregar (podem mudar a altura do cabeçalho depois do primeiro cálculo).
     ========================================================================== */
  var siteHeader = document.querySelector('.site-header');
  if (siteHeader) {
    var FOLGA_ANCORA = 20; // respiro extra abaixo do cabeçalho, além da altura exata
    var medirAlturaHeader = function () {
      var altura = Math.ceil(siteHeader.getBoundingClientRect().height) + FOLGA_ANCORA;
      document.documentElement.style.setProperty('--dc-header-height', altura + 'px');
    };
    medirAlturaHeader();

    var medirHeaderTimeout;
    window.addEventListener('resize', function () {
      window.clearTimeout(medirHeaderTimeout);
      medirHeaderTimeout = window.setTimeout(medirAlturaHeader, 150);
    });

    if (document.fonts && document.fonts.ready) {
      document.fonts.ready.then(medirAlturaHeader);
    }
    window.addEventListener('load', medirAlturaHeader);
  }

  var toggle = document.getElementById('navToggle');
  var nav = document.getElementById('siteNav');

  if (!toggle || !nav) return;

  var MOBILE_BREAKPOINT = 1280; // mesmo valor de style.css — abaixo disso, o menu é o acordeão mobile.
  function ehMobile() {
    return window.innerWidth <= MOBILE_BREAKPOINT;
  }

  function openNav() {
    nav.classList.add('is-open');
    toggle.setAttribute('aria-expanded', 'true');
    document.body.style.overflow = 'hidden';
  }

  function closeNav() {
    nav.classList.remove('is-open');
    toggle.setAttribute('aria-expanded', 'false');
    document.body.style.overflow = '';
    fecharTodosSubmenus();
  }

  toggle.addEventListener('click', function () {
    var isOpen = toggle.getAttribute('aria-expanded') === 'true';
    if (isOpen) {
      closeNav();
    } else {
      openNav();
    }
  });

  // Um clique num link de verdade (inclusive dentro de um submenu, que usa a
  // mesma classe .site-nav__link) sempre fecha o menu mobile inteiro — um
  // clique na setinha de expandir (.submenu-toggle, um elemento irmão do
  // link, nunca um .site-nav__link) nunca cai aqui.
  nav.addEventListener('click', function (event) {
    if (event.target.closest('.site-nav__link')) {
      closeNav();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
      closeNav();
      toggle.focus();
    }
  });

  /* ==========================================================================
     SUBMENUS (menu suspenso no desktop, acordeão no mobile)
     ========================================================================== */
  var itensComSubmenu = Array.prototype.slice.call(nav.querySelectorAll('.menu-item-has-children'));

  function fecharSubmenu( li ) {
    var botao = li.querySelector(':scope > .submenu-toggle');
    var submenu = li.querySelector(':scope > .sub-menu');
    li.classList.remove('is-open');
    if (botao) { botao.setAttribute('aria-expanded', 'false'); }
    if (submenu && ehMobile()) { submenu.style.maxHeight = ''; }
  }

  function abrirSubmenu( li ) {
    var botao = li.querySelector(':scope > .submenu-toggle');
    var submenu = li.querySelector(':scope > .sub-menu');
    li.classList.add('is-open');
    if (botao) { botao.setAttribute('aria-expanded', 'true'); }
    if (submenu && ehMobile()) {
      submenu.style.maxHeight = submenu.scrollHeight + 'px';
    }
    if (submenu && !ehMobile()) {
      posicionarSubmenu( li, submenu );
    }
  }

  function fecharTodosSubmenus( exceto ) {
    itensComSubmenu.forEach(function (li) {
      if (li !== exceto) { fecharSubmenu(li); }
    });
  }

  // Evita que o submenu dos itens mais à direita do cabeçalho (ex.: EM FOCO)
  // ultrapasse a borda da tela — alinha pela direita quando necessário.
  function posicionarSubmenu( li, submenu ) {
    submenu.classList.remove('sub-menu--alinhar-direita');
    var rect = submenu.getBoundingClientRect();
    if (rect.right > window.innerWidth) {
      submenu.classList.add('sub-menu--alinhar-direita');
    }
  }

  itensComSubmenu.forEach(function (li) {
    var link = li.querySelector(':scope > a.site-nav__link');
    var botao = li.querySelector(':scope > .submenu-toggle');
    if (!botao) { return; }

    botao.addEventListener('click', function (event) {
      event.stopPropagation();
      var estaAberto = li.classList.contains('is-open');
      fecharTodosSubmenus( li );
      if (estaAberto) {
        fecharSubmenu(li);
      } else {
        abrirSubmenu(li);
      }
    });

    // Seta para baixo no link principal: abre o submenu e move o foco para
    // o primeiro item — mesmo padrão de menus suspensos acessíveis.
    if (link) {
      link.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown' && !ehMobile()) {
          event.preventDefault();
          abrirSubmenu(li);
          var primeiroItem = li.querySelector('.sub-menu a');
          if (primeiroItem) { primeiroItem.focus(); }
        }
      });
    }

    // Desktop: fecha ao tirar o foco de dentro do item (tab para fora) —
    // sem isso, um submenu aberto por teclado ficaria visível mesmo depois
    // do usuário seguir em frente na navegação.
    li.addEventListener('focusout', function () {
      if (ehMobile()) { return; }
      window.requestAnimationFrame(function () {
        if (!li.contains(document.activeElement)) {
          fecharSubmenu(li);
        }
      });
    });
  });

  // Clique fora de qualquer item com submenu fecha todos (desktop).
  document.addEventListener('click', function (event) {
    if (!event.target.closest('.menu-item-has-children')) {
      fecharTodosSubmenus();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      var abertoAtual = itensComSubmenu.filter(function (li) { return li.classList.contains('is-open'); })[0];
      if (abertoAtual) {
        fecharSubmenu(abertoAtual);
        var link = abertoAtual.querySelector(':scope > a.site-nav__link');
        if (link) { link.focus(); }
      }
    }
  });

  // Ao passar de mobile para desktop (ou vice-versa) por redimensionamento
  // de janela, reseta o estado — evita um acordeão "preso" aberto com
  // max-height antigo ao cruzar o breakpoint.
  var redimensionarTimeout;
  window.addEventListener('resize', function () {
    window.clearTimeout(redimensionarTimeout);
    redimensionarTimeout = window.setTimeout(function () {
      fecharTodosSubmenus();
    }, 150);
  });

  /* ==========================================================================
     BUSCA GERAL — ícone no cabeçalho
     ========================================================================== */
  var buscaToggle = document.getElementById('searchToggle');
  var buscaPainel = document.getElementById('searchPanel');

  if (buscaToggle && buscaPainel) {
    buscaToggle.addEventListener('click', function (event) {
      event.stopPropagation();
      var estaAberto = buscaPainel.classList.contains('is-open');
      if (estaAberto) {
        buscaPainel.classList.remove('is-open');
        buscaToggle.setAttribute('aria-expanded', 'false');
      } else {
        buscaPainel.classList.add('is-open');
        buscaToggle.setAttribute('aria-expanded', 'true');
        var campo = buscaPainel.querySelector('input[type="search"]');
        if (campo) { campo.focus(); }
      }
    });

    document.addEventListener('click', function (event) {
      if (buscaPainel.classList.contains('is-open') && !event.target.closest('#searchPanel') && !event.target.closest('#searchToggle')) {
        buscaPainel.classList.remove('is-open');
        buscaToggle.setAttribute('aria-expanded', 'false');
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && buscaPainel.classList.contains('is-open')) {
        buscaPainel.classList.remove('is-open');
        buscaToggle.setAttribute('aria-expanded', 'false');
        buscaToggle.focus();
      }
    });
  }

  /* ==========================================================================
     VAGAS & CURRÍCULOS — ids de âncora para "Buscar vagas" / "Buscar
     profissionais" no painel inicial do plugin (inc/public-forms.php), sem
     alterar nenhum arquivo do plugin: os títulos "Vagas em aberto" e
     "Currículos disponíveis" já existem no HTML gerado por ele — aqui só
     recebem um id, só para servir de destino de âncora no menu/atalhos.
     Não faz nada em nenhuma outra página (o seletor só existe aqui).
     ========================================================================== */
  var painelOportunidades = document.querySelector('.dco-oportunidades');
  if (painelOportunidades) {
    Array.prototype.forEach.call(painelOportunidades.querySelectorAll('h3'), function (heading) {
      var texto = heading.textContent.trim();
      if (texto === 'Vagas em aberto') {
        heading.id = 'busca-vagas';
      } else if (texto === 'Currículos disponíveis') {
        heading.id = 'busca-curriculos';
      }
    });
  }
})();
