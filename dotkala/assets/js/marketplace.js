(function () {
 'use strict';
 function banners(root) {
  root.querySelectorAll('[data-dk-market-banner]').forEach(function (banner) {
   if (banner.dataset.ready) return;
   banner.dataset.ready = '1';
   var slides = Array.from(banner.querySelectorAll('[data-dk-market-slide]'));
   var buttons = Array.from(banner.querySelectorAll('[data-dk-slide-to]'));
   var current=0, timer, paused=false, hovered=false, focused=false, touchX=null;
   var motion=window.matchMedia('(prefers-reduced-motion: reduce)');
   var interval=Number(banner.dataset.interval)||0;
   var pause=banner.querySelector('[data-dk-banner-pause]');
   function schedule(){clearTimeout(timer);if(interval&&slides.length>1&&!paused&&!hovered&&!focused&&!document.hidden&&!motion.matches)timer=setTimeout(function(){show(current+1);},interval);}
   function show(index) {
    current=(index+slides.length)%slides.length;
    slides.forEach(function (slide, i) { slide.hidden = i !== current; });
    buttons.forEach(function (button, i) { button.setAttribute('aria-pressed', String(i === current)); });
    schedule();
   }
   buttons.forEach(function (button, index) {
    button.addEventListener('click', function () { show(index); });
    button.addEventListener('keydown', function (event) {
     if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
     event.preventDefault();
     var next = (index + (event.key === 'ArrowLeft' ? 1 : -1) + slides.length) % slides.length;
     show(next); buttons[next].focus();
    });
   });
   if(pause){pause.hidden=!interval;pause.addEventListener('click',function(){paused=!paused;pause.setAttribute('aria-pressed',String(paused));pause.textContent=paused?'پخش':'توقف';pause.setAttribute('aria-label',paused?'ادامه پخش خودکار':'توقف پخش خودکار');schedule();});}
   var prev=banner.querySelector('[data-dk-banner-prev]'),next=banner.querySelector('[data-dk-banner-next]');
   if(prev)prev.addEventListener('click',function(){show(current-1);});if(next)next.addEventListener('click',function(){show(current+1);});
   banner.addEventListener('pointerenter',function(){hovered=true;schedule();});banner.addEventListener('pointerleave',function(){hovered=false;schedule();});
   banner.addEventListener('focusin',function(){focused=true;schedule();});banner.addEventListener('focusout',function(){setTimeout(function(){focused=banner.contains(document.activeElement);schedule();},0);});
   banner.addEventListener('touchstart',function(e){touchX=e.touches[0].clientX;},{passive:true});banner.addEventListener('touchend',function(e){if(touchX===null)return;var delta=e.changedTouches[0].clientX-touchX;touchX=null;if(Math.abs(delta)>40)show(current+(delta>0?1:-1));},{passive:true});
   document.addEventListener('visibilitychange',schedule);motion.addEventListener('change',schedule);schedule();
  });
 }
 function rails(root){root.querySelectorAll('[data-dk-product-rail]').forEach(function(rail){
  if(rail.dataset.ready)return;rail.dataset.ready='1';var list=rail.querySelector('.dk-market-rail__products'),prev=rail.querySelector('[data-dk-rail-prev]'),next=rail.querySelector('[data-dk-rail-next]');
  function update(){var pos=Math.abs(list.scrollLeft),max=list.scrollWidth-list.clientWidth;prev.disabled=pos<2;next.disabled=pos>=max-2;prev.hidden=next.hidden=max<2;}
  function move(direction){var card=list.querySelector('.dk-card'),amount=card?card.getBoundingClientRect().width+10:list.clientWidth;list.scrollBy({left:direction*(getComputedStyle(list).direction==='rtl'?-amount:amount),behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'});}
  prev.addEventListener('click',function(){move(-1);});next.addEventListener('click',function(){move(1);});list.addEventListener('scroll',update,{passive:true});
  list.addEventListener('keydown',function(e){if(e.target!==list)return;if(['ArrowLeft','ArrowRight','Home','End'].indexOf(e.key)<0)return;e.preventDefault();if(e.key==='Home'||e.key==='End'){list.scrollLeft=e.key==='Home'?0:(getComputedStyle(list).direction==='rtl'?-1:1)*list.scrollWidth;update();}else move(e.key==='ArrowLeft'?1:-1);});
  new ResizeObserver(update).observe(list);update();
 });}
 banners(document);rails(document);
 if (window.jQuery) window.jQuery(window).on('elementor/frontend/init', function () {
  window.elementorFrontend.hooks.addAction('frontend/element_ready/dotkala-market-banner.default', function (scope) { banners(scope[0]); });
  window.elementorFrontend.hooks.addAction('frontend/element_ready/dotkala-offer-rail.default', function (scope) { rails(scope[0]); });
 });
 var categories = document.querySelector('[data-dk-market-categories]');
 var categoryPanel = document.getElementById('dk-market-categories');
 function closeCategories() { if (categoryPanel) categoryPanel.hidden = true; if (categories) categories.setAttribute('aria-expanded', 'false'); }
 if (categories && categoryPanel) {
  categories.addEventListener('click', function () { categoryPanel.hidden = !categoryPanel.hidden; categories.setAttribute('aria-expanded', String(!categoryPanel.hidden)); });
  document.addEventListener('click', function (event) { if (!event.target.closest('.dk-market-category-menu')) closeCategories(); });
  document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && !categoryPanel.hidden) { closeCategories(); categories.focus(); } });
 }
 var input = document.querySelector('[data-dk-header-search]');
 var results = document.querySelector('[data-dk-header-results]');
 if (!input || !results || !window.Dotkala) return;
 var timer, controller;
 input.addEventListener('input', function () {
  clearTimeout(timer); if (controller) controller.abort();
  var term = input.value.trim();
  results.hidden = true; results.innerHTML = '';
  if (term.length < 2) return;
  timer = setTimeout(function () {
   controller = new AbortController();
   fetch(window.Dotkala.restUrl('search') + '?q=' + encodeURIComponent(term), { credentials: 'same-origin', signal: controller.signal })
    .then(function (response) { if (!response.ok) throw new Error('Search unavailable'); return response.json(); })
    .then(function (data) { if (input.value.trim() !== term) return; results.innerHTML = data.html || ''; results.hidden = !results.textContent.trim(); })
    .catch(function (error) { if (error.name !== 'AbortError') results.hidden = true; });
  }, 260);
 });
 input.addEventListener('keydown', function (event) { if (event.key === 'Escape') { clearTimeout(timer); if (controller) controller.abort(); results.hidden = true; } });
 document.addEventListener('click', function (event) { if (!event.target.closest('.dk-market-header-search')) results.hidden = true; });
})();
