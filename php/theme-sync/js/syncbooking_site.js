/* ============================================================
   VILLA ROSA RESORT — shared header / footer / interactions
   Each page sets <body data-page="..."> to mark the active link.

   ┌──────────────────────────────────────────────────────────┐
   │  EDIT EVERYTHING FROM THE CONFIG OBJECT BELOW.             │
   │  Brand, colours, all nav/footer text and links, languages,│
   │  contacts and socials live in CONFIG — no need to touch    │
   │  the builder code further down.                            │
   └──────────────────────────────────────────────────────────┘
   ============================================================ */
(function(){

  /* ===================== CONFIG =====================
     Define `window.SBTW_CONFIG = {...}` BEFORE this script loads
     to override any of these values per-site. If it isn't set,
     the defaults below are used. */
  var CONFIG = window.SBTW_CONFIG || {

    /* ---- Brand ---- */
    brand: {
      name: "Villa Rosa Resort",
      logo:       "assets/images/logo.png",
      logoFooter: "assets/images/logo.png",
      bookingUrl: "https://syncbooking.com"   // "Book Now" button target
    },

    /* ---- Colours · GENERAL PALETTE -----------------------------------
       One place to recolour the WHOLE theme. Each value below feeds a CSS
       variable used across every page, so changing it here re-tints that
       element everywhere it appears. The values are the current theme —
       edit any of them, or set "" to fall back to the built-in default. */
    colors: {
      /* — Neutrals & surfaces — */
      pageBg:      "#f6f2ea",   // page background
      surface:     "#fbf8f2",   // cards & raised panels
      ink:         "#2b2723",   // primary text & headings
      muted:       "#7d7468",   // secondary / helper text
      line:        "#e6dfd2",   // borders & dividers

      /* — Brand accent (buttons, prices, links, active nav, header bar, footer) — */
      primary:     "#8a463f",   // main accent colour
      primaryDeep: "#73362f",   // darker shade — hover, dropdowns, drawer
      primarySoft: "#a8645a",   // soft accent variant
      rose:        "#b47e6e",   // overlines, underlines, fine accents
      gold:        "#a98c5b",   // occasional detail colour

      /* — Header / footer text (empty = inherit the palette default) — */
      headerText:  "",          // desktop nav link colour (default: warm cream)
      footerBg:    "",          // footer background (default: primary)
      footerText:  "",          // footer text colour (default: soft rose)
    },

    /* ---- Main navigation (order matters) ----
       Types:
         {type:"link",  page:"home",  label:"Home",  href:"home.html"}
         {type:"group", label:"Accommodation", active:["houses"], items:[...]}
       `page` matches <body data-page="..."> to highlight the active item. */
    nav: [
      {type:"link", page:"home",  label:"Home",  href:"home.html"},
      {type:"link", page:"villa", label:"Villa", href:"villa.html"},
      {type:"group", label:"Accommodation", active:["houses"], items:[
        {label:"Rooms",             href:"houses.html"},
        {label:"Whole Villa",       href:"whole-villa.html"},
        {label:"Price & Condition", href:"price-and-condition.html"},
        {divider:true},
        {label:"Book Now", href:"@booking", book:true}   // @booking = brand.bookingUrl
      ]},
      {type:"link", page:"spa", label:"SPA & Wellness", href:"spa-wellness.html"},
      {type:"group", label:"Discover", active:["experiences","surroundings"], items:[
        {label:"Experiences",  href:"experiences.html"},
        {label:"Surroundings", href:"surroundings.html"}
      ]},
      {type:"link", page:"offers",   label:"Offers",   href:"offers.html"},
      {type:"link", page:"contacts", label:"Contacts", href:"contacts.html"}
    ],

    /* ---- Languages (first one is shown as active) ---- */
    languages: [
      {code:"EN", name:"English",  href:"#"},
      {code:"IT", name:"Italiano", href:"#"},
      {code:"DE", name:"Deutsch",  href:"#"},
      {code:"FR", name:"Français", href:"#"},
      {code:"ES", name:"Español",  href:"#"}
    ],
    langInlineCount: 2,   // how many languages show inline before the "more" dropdown

    /* ---- Footer ---- */
    footer: {
      addressTitle: "Villa Rosa Resort",
      addressHref:  "https://maps.app.goo.gl/PjihQ243sU2ZcT4m9",
      addressLines: ["Viale P. Orlando, 1", "70014 Conversano (Bari)", "Puglia, Italy"],
      contactsTitle: "Contacts",
      phones: [
        {label:"T. +39 338 250 7545", tel:"+393382507545"},
        {label:"T. +39 320 609 0558", tel:"+393206090558"}
      ],
      email: "villarosasuites@gmail.com",
      socialTitle: "Stay in touch",
      whatsapp:  "https://wa.me/393206090558",
      facebook:  "https://www.facebook.com/villarosaresort/",
      instagram: "https://www.instagram.com/villarosaresortpuglia/",
      legal: "© 2026 Villa Rosa Resort — An Apulia Villa · VAT IT08825490728 · CIN IT072019B400085362 · All rights reserved",
      privacyLabel: "Privacy Policy",
      privacyHref:  "https://syncbooking.com/",
      poweredLabel: "Powered by SyncBooking",
      poweredHref:  "https://syncbooking.com"
    }
  };
  /* =================== END CONFIG =================== */

  /* Interface labels: CONFIG.i18n is printed by the theme through the WordPress
     translation functions, so these follow the site's language. The English
     words below are only the fallback for running this file without WordPress. */
  var SBTW_I18N = CONFIG.i18n || {};
  function sbtwT(key, fallback){
    return String(SBTW_I18N[key] || fallback).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  }


  var BASE = document.body.getAttribute('data-base') || '';
  var page = document.body.getAttribute('data-page') || '';
  function url(h){ if(!h || h === '#') return '#'; if(h === '@booking') return CONFIG.brand.bookingUrl; if(/^(https?:|tel:|mailto:|#)/.test(h)) return h; return BASE + h; }
  function cur(p){ return p && p === page ? ' class="sbtw-current"' : ''; }
  function esc(s){ return String(s).replace(/&/g,'&amp;'); }

  // apply the general palette to CSS variables (a token may feed >1 variable)
  (function(){
    var c = CONFIG.colors || {}, map = {
      pageBg:'--bg', surface:'--surface', ink:'--ink', muted:'--muted', line:'--line',
      primary:'--green', primaryDeep:'--green-deep', primarySoft:'--green-soft',
      rose:'--rose', gold:'--gold',
      headerText:'--sbtw-header-text', footerBg:'--sbtw-footer-bg', footerText:'--sbtw-footer-text'
    }, css = '';
    for(var k in map){
      if(c[k]){ var v = [].concat(map[k]); for(var i=0;i<v.length;i++){ css += v[i]+':'+c[k]+';'; } }
    }
    if(css){ var s=document.createElement('style'); s.textContent=':root{'+css+'}'; document.head.appendChild(s); }
  })();

  var WA_SVG = '<svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15l-1.3 4.7 4.8-1.3A10 10 0 1 0 12 2Zm5.6 14.2c-.2.6-1.2 1.2-1.7 1.2-.4 0-1 .1-3.1-.8-2.6-1.1-4.3-3.8-4.4-4-.1-.2-1-1.4-1-2.6 0-1.2.6-1.8.9-2 .2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.4.6c-.1.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.2.1.4.1.5-.1l.7-.9c.2-.2.4-.2.6-.1l1.9.9c.2.1.4.2.4.3.1.2.1.6 0 1Z"/></svg>';
  var FB_SVG = '<svg viewBox="0 0 24 24"><path d="M14 8.5V7c0-.8.2-1.2 1.3-1.2H17V3h-2.5C11.6 3 11 4.7 11 6.7V8.5H9V12h2v9h3v-9h2.4l.4-3.5H14Z"/></svg>';
  var IG_SVG = '<svg viewBox="0 0 24 24"><path d="M12 2.2c3.2 0 3.6 0 4.8.1 1.2 0 1.8.3 2.2.4.6.2 1 .4 1.4.9.5.4.7.8.9 1.4.1.4.4 1 .4 2.2.1 1.2.1 1.6.1 4.8s0 3.6-.1 4.8c0 1.2-.3 1.8-.4 2.2-.2.6-.4 1-.9 1.4-.4.5-.8.7-1.4.9-.4.1-1 .4-2.2.4-1.2.1-1.6.1-4.8.1s-3.6 0-4.8-.1c-1.2 0-1.8-.3-2.2-.4-.6-.2-1-.4-1.4-.9-.5-.4-.7-.8-.9-1.4-.1-.4-.4-1-.4-2.2C2.2 15.6 2.2 15.2 2.2 12s0-3.6.1-4.8c0-1.2.3-1.8.4-2.2.2-.6.4-1 .9-1.4.4-.5.8-.7 1.4-.9.4-.1 1-.4 2.2-.4C8.4 2.2 8.8 2.2 12 2.2Zm0 3.2A6.6 6.6 0 1 0 18.6 12 6.6 6.6 0 0 0 12 5.4Zm0 10.9A4.3 4.3 0 1 1 16.3 12 4.3 4.3 0 0 1 12 16.3Zm6.8-11.2a1.5 1.5 0 1 1-1.5-1.5 1.5 1.5 0 0 1 1.5 1.5Z"/></svg>';

  /* ---- build desktop nav from CONFIG.nav ---- */
  var navHTML = CONFIG.nav.map(function(item){
    if(item.type === 'group'){
      var isActive = (item.active||[]).indexOf(page) !== -1;
      var inner = item.items.map(function(s){
        if(s.divider) return '<div class="sbtw-divider"></div>';
        return '<a'+(s.book?' class="sbtw-sub-book"':'')+' href="'+url(s.href)+'"><span class="sbtw-t">'+esc(s.label)+'</span></a>';
      }).join('');
      return '<div class="sbtw-has-sub">'+
        '<span class="sbtw-top'+(isActive?' sbtw-current':'')+'">'+esc(item.label)+' <i class="sbtw-chev"></i></span>'+
        '<div class="sbtw-sub">'+inner+'</div>'+
      '</div>';
    }
    return '<a href="'+url(item.href)+'"'+cur(item.page)+'>'+esc(item.label)+'</a>';
  }).join('');

  /* ---- build language switcher ----
     Robust to any number of languages: with 1 or 2 languages (or up to
     langInlineCount) the codes show inline with no dropdown; the "more"
     menu only appears when there are extra languages beyond the inline ones. */
  var langs = CONFIG.languages || [], inlineN = CONFIG.langInlineCount || 2;
  var inlineLangs = langs.slice(0, inlineN);
  var moreLangs = langs.slice(inlineN);
  var langInline = inlineLangs.map(function(l, i){
    return '<a href="'+url(l.href)+'"'+(i===0?' class="sbtw-active"':'')+'>'+esc(l.code)+'</a>';
  }).join('<span class="sbtw-sep">/</span>');
  var langToggle;
  if(moreLangs.length){
    var langMore = moreLangs.map(function(l){
      return '<a href="'+url(l.href)+'">'+esc(l.code)+' <span>'+esc(l.name)+'</span></a>';
    }).join('');
    langToggle =
      '<div class="sbtw-lang-toggle">'+ langInline +'<span class="sbtw-sep">/</span>'+
        '<div class="sbtw-lang-more">'+
          '<span class="sbtw-lang-more-btn" aria-label="Other languages"><i class="sbtw-chev"></i></span>'+
          '<div class="sbtw-lang-menu">'+ langMore +'</div>'+
        '</div>'+
      '</div>';
  } else {
    langToggle = '<div class="sbtw-lang-toggle">'+ langInline +'</div>';
  }

  var header =
  '<header id="hdr">'+
    '<a class="sbtw-logo" href="'+url('home.html')+'"><img src="'+url(CONFIG.brand.logo)+'" alt="'+esc(CONFIG.brand.name)+'" /></a>'+
    '<nav class="sbtw-main">'+ navHTML +'</nav>'+
    '<div class="sbtw-actions-desktop">'+ langToggle +'</div>'+
    '<button class="sbtw-burger" id="burger" aria-label="'+sbtwT('menu','Menu')+'"><span></span><span></span><span></span></button>'+
  '</header>';

  /* ---- build drawer (mobile) from the same CONFIG.nav ---- */
  var groupN = 0;
  var drawerNav = CONFIG.nav.map(function(item){
    if(item.type === 'group'){
      groupN++;
      var id = 'grp'+groupN;
      var inner = item.items.map(function(s){
        if(s.divider) return '';
        return '<a'+(s.book?' class="sbtw-sub-book"':'')+' href="'+url(s.href)+'">'+esc(s.label)+'</a>';
      }).join('');
      return '<button type="button" class="sbtw-drawer-label" data-acc="'+id+'">'+esc(item.label)+'<i class="sbtw-chev"></i></button>'+
             '<div class="sbtw-sub-m" id="'+id+'">'+inner+'</div>';
    }
    return '<a href="'+url(item.href)+'">'+esc(item.label)+'</a>';
  }).join('');
  var drawerLangs = langs.map(function(l,i){
    return '<a href="'+url(l.href)+'"'+(i===0?' class="sbtw-active"':'')+'>'+esc(l.code)+'</a>';
  }).join('');

  var drawer =
  '<div class="sbtw-drawer" id="drawer">'+
    '<button class="sbtw-close" id="closeDrawer" aria-label="'+sbtwT('close','Close')+'">&times;</button>'+
    drawerNav +
    '<div class="sbtw-lang-m">'+
      '<span class="sbtw-lang-m-label">'+sbtwT('language','Language')+'</span>'+
      '<div class="sbtw-lang-m-row">'+ drawerLangs +'</div>'+
    '</div>'+
  '</div>';

  /* ---- footer ---- */
  var F = CONFIG.footer;
  var phonesHTML = F.phones.map(function(p){ return '<a href="tel:'+p.tel+'">'+esc(p.label)+'</a>'; }).join('<br/>');
  var addressHTML = F.addressLines.map(esc).join('<br/>');
  var socialsHTML = '';
  if(F.whatsapp)  socialsHTML += '<a href="'+F.whatsapp+'" aria-label="WhatsApp">'+WA_SVG+'</a>';
  if(F.facebook)  socialsHTML += '<a href="'+F.facebook+'" aria-label="Facebook">'+FB_SVG+'</a>';
  if(F.instagram) socialsHTML += '<a href="'+F.instagram+'" aria-label="Instagram">'+IG_SVG+'</a>';

  var footer =
  '<footer data-screen-label="Footer">'+
    '<div class="sbtw-wrap">'+
      '<div class="sbtw-foot-grid">'+
        '<div class="sbtw-reveal sbtw-foot-logo">'+
          '<a class="sbtw-logo" href="'+url('home.html')+'"><img src="'+url(CONFIG.brand.logoFooter)+'" alt="'+esc(CONFIG.brand.name)+'" /></a>'+
        '</div>'+
        '<div class="sbtw-reveal">'+
          '<h4>'+esc(F.addressTitle)+'</h4>'+
          '<p><a href="'+F.addressHref+'">'+addressHTML+'</a></p>'+
        '</div>'+
        '<div class="sbtw-reveal">'+
          '<h4>'+esc(F.contactsTitle)+'</h4>'+
          '<p>'+phonesHTML+'<br/><a href="mailto:'+F.email+'">'+esc(F.email)+'</a></p>'+
        '</div>'+
        '<div class="sbtw-reveal">'+
          '<h4>'+esc(F.socialTitle)+'</h4>'+
          '<div class="sbtw-socials">'+ socialsHTML +'</div>'+
        '</div>'+
      '</div>'+
      '<div class="sbtw-legal">'+
        '<span>'+esc(F.legal)+'</span>'+
        '<span style="display:flex;gap:18px;"><a href="'+F.privacyHref+'">'+esc(F.privacyLabel)+'</a><a href="'+F.poweredHref+'">'+esc(F.poweredLabel)+'</a></span>'+
      '</div>'+
    '</div>'+
  '</footer>';

  var totop = '<button class="sbtw-totop" id="totop" aria-label="'+sbtwT('scrollTop','Scroll to top')+'"><svg viewBox="0 0 24 24"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>';
  var lightbox = '<div class="sbtw-lightbox" id="lightbox"><button class="sbtw-lx-close" aria-label="'+sbtwT('close','Close')+'">&times;</button><button class="sbtw-lx-nav sbtw-lx-prev" aria-label="'+sbtwT('previous','Previous')+'">&#8249;</button><div class="sbtw-lx-stage"><img alt="" /><span class="sbtw-lx-count"></span></div><button class="sbtw-lx-nav sbtw-lx-next" aria-label="'+sbtwT('next','Next')+'">&#8250;</button></div>';

  // inject
  document.body.insertAdjacentHTML('afterbegin', header + drawer);
  document.body.insertAdjacentHTML('beforeend', footer + lightbox);

  // ---- interactions ----
  var hdr = document.getElementById('hdr');
  function onScroll(){
    var y = window.scrollY;
    hdr.classList.toggle('sbtw-scrolled', y > 60);
  }
  window.addEventListener('scroll', onScroll, {passive:true});
  onScroll();

  var drawerEl = document.getElementById('drawer');
  function openDrawer(){ drawerEl.scrollTop = 0; drawerEl.classList.add('sbtw-open'); document.documentElement.classList.add('sbtw-menu-open'); document.body.classList.add('sbtw-menu-open'); }
  function closeDrawer(){ drawerEl.classList.remove('sbtw-open'); document.documentElement.classList.remove('sbtw-menu-open'); document.body.classList.remove('sbtw-menu-open'); }
  document.getElementById('burger').addEventListener('click', openDrawer);
  document.getElementById('closeDrawer').addEventListener('click', closeDrawer);
  drawerEl.querySelectorAll('.sbtw-drawer-label[data-acc]').forEach(function(btn){
    btn.addEventListener('click', function(){
      this.classList.toggle('sbtw-expanded');
      var panel = document.getElementById(this.getAttribute('data-acc'));
      if(panel) panel.classList.toggle('sbtw-expanded');
    });
  });
  drawerEl.querySelectorAll('a').forEach(function(a){ a.addEventListener('click', closeDrawer); });


  // reveal on scroll
  var io = new IntersectionObserver(function(entries){
    entries.forEach(function(e){ if(e.isIntersecting){ e.target.classList.add('sbtw-in'); io.unobserve(e.target); } });
  }, {threshold:0.12, rootMargin:'0px 0px -8% 0px'});
  document.querySelectorAll('.sbtw-reveal').forEach(function(el,i){
    el.style.transitionDelay = (i % 3) * 90 + 'ms';
    io.observe(el);
  });

  // ---- media carousel (existing photo becomes a gallery) ----
  document.querySelectorAll('[data-carousel]').forEach(function(car){
    var imgs = [].slice.call(car.querySelectorAll('.sbtw-mc-track img'));
    if(imgs.length < 2) return;
    var dotsWrap = car.querySelector('.sbtw-mc-dots');
    var i = 0, timer;
    imgs.forEach(function(im, n){
      var d = document.createElement('button');
      d.type = 'button';
      d.setAttribute('aria-label', String(SBTW_I18N.goToPhoto || 'Go to photo %d').replace('%d', n+1));
      d.addEventListener('click', function(e){ e.stopPropagation(); go(n); restart(); });
      if(dotsWrap) dotsWrap.appendChild(d);
    });
    var dots = dotsWrap ? [].slice.call(dotsWrap.children) : [];
    function go(n){
      i = (n + imgs.length) % imgs.length;
      imgs.forEach(function(im,k){ im.classList.toggle('sbtw-active', k===i); });
      dots.forEach(function(d,k){ d.classList.toggle('sbtw-active', k===i); });
    }
    function next(){ go(i+1); }
    function prev(){ go(i-1); }
    function restart(){ clearInterval(timer); timer = setInterval(next, 5500); }
    var nx = car.querySelector('.sbtw-mc-next'), pv = car.querySelector('.sbtw-mc-prev');
    if(nx) nx.addEventListener('click', function(e){ e.stopPropagation(); next(); restart(); });
    if(pv) pv.addEventListener('click', function(e){ e.stopPropagation(); prev(); restart(); });
    go(0); restart();
  });

  // ---- lightbox (binds to any img[data-lightbox], scanned live so content added
  // later - AJAX search results, Split Booking cards, etc. - works too) ----
  var lb = document.getElementById('lightbox');
  var lbImg = lb.querySelector('img');
  var lbCount = lb.querySelector('.sbtw-lx-count');
  var imgs = [];
  var idx = 0;
  // Raccoglie SOLO le immagini della stessa galleria (struttura in alto, o la
  // singola stanza/mosaico), non tutte quelle della pagina: altrimenti "All
  // Photos" di una sezione scorreva anche tra le foto delle altre sezioni.
  var LB_SCOPE_SEL = '.bk-room-media, .bk-gallery-grid, .sbtw-mosaic, .bk-included-room';
  function collectImgs(scopeEl){
    var root = scopeEl || document;
    return [].slice.call(root.querySelectorAll('img[data-lightbox]'));
  }
  function show(i){
    idx = (i + imgs.length) % imgs.length;
    lbImg.src = imgs[idx].getAttribute('data-full') || imgs[idx].src;
    if(lbCount) lbCount.textContent = (idx+1) + ' / ' + imgs.length;
  }
  function openAt(i){ show(i); lb.classList.add('sbtw-open'); }
  document.addEventListener('click', function(e){
    var im = e.target.closest('img[data-lightbox]');
    if(!im) return;
    var scope = im.closest(LB_SCOPE_SEL) || document;
    imgs = collectImgs(scope);
    openAt(Math.max(0, imgs.indexOf(im)));
  });
  // "Show all photos" buttons open the lightbox at the first image of their mosaic
  document.querySelectorAll('.sbtw-m-allbtn').forEach(function(btn){
    btn.addEventListener('click', function(){
      var scope = btn.closest('.sbtw-mosaic');
      imgs = collectImgs(scope);
      var first = scope ? scope.querySelector('img[data-lightbox]') : null;
      openAt(first ? Math.max(0, imgs.indexOf(first)) : 0);
    });
  });
  // booking page: "All Photos" (room) + gallery grid button open the lightbox
  document.addEventListener('click', function(e){
    var btn = e.target.closest('.bk-room-allphotos, .bk-gallery-allbtn');
    if(!btn) return;
    e.preventDefault();
    var scope = btn.closest('.bk-room-media') || btn.closest('.bk-gallery-grid') || document;
    imgs = collectImgs(scope);
    var first = scope.querySelector('img[data-lightbox]');
    openAt(first ? Math.max(0, imgs.indexOf(first)) : 0);
  });
  lb.querySelector('.sbtw-lx-close').addEventListener('click', function(){ lb.classList.remove('sbtw-open'); });
  lb.querySelector('.sbtw-lx-prev').addEventListener('click', function(e){ e.stopPropagation(); show(idx-1); });
  lb.querySelector('.sbtw-lx-next').addEventListener('click', function(e){ e.stopPropagation(); show(idx+1); });
  lb.addEventListener('click', function(e){ if(e.target === lb || e.target.classList.contains('sbtw-lx-stage')) lb.classList.remove('sbtw-open'); });
  // swipe on touch
  var tx = 0;
  lbImg.addEventListener('touchstart', function(e){ tx = e.changedTouches[0].clientX; }, {passive:true});
  lbImg.addEventListener('touchend', function(e){
    var dx = e.changedTouches[0].clientX - tx;
    if(Math.abs(dx) > 45) show(dx < 0 ? idx+1 : idx-1);
  }, {passive:true});
  document.addEventListener('keydown', function(e){
    if(!lb.classList.contains('sbtw-open')) return;
    if(e.key === 'Escape') lb.classList.remove('sbtw-open');
    if(e.key === 'ArrowLeft') show(idx-1);
    if(e.key === 'ArrowRight') show(idx+1);
  });
})();
