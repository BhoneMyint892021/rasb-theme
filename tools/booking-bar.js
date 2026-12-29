/* Booking bar of the homepage (board: Bike type · Pick-up · Return · Book on WhatsApp).
   Opens WhatsApp with the bike type, the dates and a price estimate (cheapest bike of the type,
   day / week / month price like MRB / MCRB). Event booking_start for GTM (rule 13). */
(function(){
  var f=document.getElementById('rasb-booking'); if(!f){return;}
  var H=window.RASB_HOME||{}, from=f.querySelector('#b-from'), to=f.querySelector('#b-to'), type=f.querySelector('#b-type');
  function iso(d){return d.toISOString().slice(0,10);}
  var t=new Date(); t.setHours(12); var t1=new Date(t.getTime()+86400000), t8=new Date(t.getTime()+8*86400000);
  // Nothing pre-filled (developer, 8 Dec 2026): only the earliest dates allowed.
  if(from){from.min=iso(t);} if(to){to.min=iso(t1);}
  if(from&&to){from.addEventListener('change',function(){if(from.value){var n=new Date(from.value); n.setDate(n.getDate()+1); to.min=iso(n); if(to.value&&to.value<=from.value){to.value='';}}});}
  var RATES=H.rates||{0:[300,1400,3000],1:[900,3500,9000],2:[300,1400,3000],3:[2500,14000,40000]};
  function est(i,days){var r=RATES[i]; if(!r||!days){return 0;} /* client, 28 Dec 2026: 1-6 days = day price, 7-29 days = week price / 7, never more than the month price, from 30 days = month price / 30. */ return Math.round(days>=30?r[2]/30*days:(days>=7?Math.min(r[1]/7*days,r[2]||Infinity):r[0]*days));}
  f.addEventListener('submit',function(e){
    e.preventDefault();
    var a=new Date(from.value), b=new Date(to.value), days=Math.round((b-a)/86400000);
    if(!type.value&&type.selectedIndex<1){type.focus(); return;}
    var bike=type.options[type.selectedIndex].text.split(' — ')[0];
    var lines=['Hi! I found you on rentascooterbangkok.com.','I would like to book:','Bike: '+bike];
    if(from.value){lines.push('Pick-up: '+from.value);} if(to.value){lines.push('Return: '+to.value);}
    if(days>0){var p=est(type.selectedIndex-1,days); lines.push(days+' day'+(days>1?'s':'')+(p?' · estimate from ฿'+p.toLocaleString('en-US'):''));}
    if(window.rasbTrack){window.rasbTrack('booking_start','home_booking_box',{bike:bike,rental_days:days>0?days:0});window.rasbTrack('whatsapp_click','home_booking_box',{bike:bike});}
    window.open('https://wa.me/'+(H.wa||'66905423035')+'?text='+encodeURIComponent(lines.join('\n')),'_blank','noopener');
  });
})();
/* Header menu button (under 1180px the menu folds, like the phone board). */
(function(){
  var btn=document.querySelector('.menu-btn'), nav=document.getElementById('rasb-nav'); if(!btn||!nav){return;}
  btn.addEventListener('click',function(){var o=btn.getAttribute('aria-expanded')!=='true'; btn.setAttribute('aria-expanded',o); nav.classList.toggle('is-open',o); document.documentElement.classList.toggle('rasb-menu-open',o);fit();setTimeout(fit,350);}); /* The page behind the open menu does not scroll, like MCRB (0.15.54). */
  /* 0.15.56: the open menu ends exactly where the phone bottom bar starts (also with the WordPress bar on top), so its last button is never behind it. */
  function fit(){if(!nav.classList.contains('is-open')){nav.style.maxHeight=nav.style.minHeight='';return;} var bar=document.querySelector('body>.bar'), h=Math.max(160,window.innerHeight-nav.getBoundingClientRect().top-(bar?bar.offsetHeight:0))+'px'; nav.style.maxHeight=h; nav.style.minHeight=window.innerWidth<600?h:'';}
  window.addEventListener('resize',fit);
})();
/* Sticky header like MCRB: html.is-scrolled once the page is scrolled (smaller logo + shadow). */
(function(){
  var root=document.documentElement, on=false;
  function check(){var y=window.scrollY, s=on?y>8:y>64; if(s!==on){on=s; root.classList.toggle('is-scrolled',s);}} /* Two limits, so it never flickers. */
  window.addEventListener('scroll',check,{passive:true}); check();
})();
/* Phones: dots under the swipe row of reviews (like MCRB). */
(function(){
  var row=document.querySelector('.rv-light .grid3'); if(!row){return;}
  var cards=row.querySelectorAll('.review'); if(cards.length<2){return;}
  var dots=document.createElement('div'); dots.className='rv-dots'; dots.setAttribute('aria-label','Reviews');
  [].forEach.call(cards,function(c,i){var b=document.createElement('button'); b.type='button'; b.setAttribute('aria-label','Review '+(i+1)); b.addEventListener('click',function(){row.scrollTo({left:c.offsetLeft-row.offsetLeft,behavior:'smooth'});}); dots.appendChild(b);});
  row.parentNode.insertBefore(dots,row.nextSibling);
  function mark(){var x=row.scrollLeft, best=0, d=1e9; [].forEach.call(cards,function(c,i){var dd=Math.abs(c.offsetLeft-row.offsetLeft-x); if(dd<d){d=dd;best=i;}}); [].forEach.call(dots.children,function(b,i){b.setAttribute('aria-current',i===best?'true':'false');});}
  row.addEventListener('scroll',mark,{passive:true}); mark();
})();
/* Live price estimate under the booking button (hero card, developer 9 Dec 2026). */
(function(){
  var f=document.getElementById('rasb-booking'), out=f&&f.querySelector('.booking__est'); if(!out){return;}
  /* Words from the page's translated word list (#rasb-i18n), not translated live (step 11, client 16 Dec 2026). */
  function W(k,d){var e=document.querySelector('#rasb-i18n [data-i18n="'+k+'"]');var t=e?e.textContent.trim():'';return t||d;} out.setAttribute('data-no-translation','');
  var R={0:[300,1400,3000],1:[900,3500,9000],2:[300,1400,3000],3:[2500,14000,40000]};
  function est(i,days){var r=R[i]; if(!r||!days){return 0;} return Math.round(days>=30?r[2]/30*days:(days>=7?Math.min(r[1]/7*days,r[2]||Infinity):r[0]*days));}
  function up(){var t=f.querySelector('#b-type'), a=f.querySelector('#b-from').value, b=f.querySelector('#b-to').value, i=t.selectedIndex-1, days=(a&&b)?Math.round((new Date(b)-new Date(a))/86400000):0;
    var th=/^th/i.test(document.documentElement.lang||''); /* Thai pages (Thai check, 11 Dec 2026): TranslatePress does not translate this live text. */
    out.innerHTML=(i>=0&&days>0)?(th?'ราคาประมาณ <b>฿'+est(i,days).toLocaleString('en-US')+'</b> สำหรับ '+days+' วัน · มัดจำเริ่มต้น ฿2,000':W(days>1?'home-estn':'home-est1','Estimate: <b>{p}</b> for {d} day'+(days>1?'s':'')+' · deposit from ฿2,000').replace('{p}','฿'+est(i,days).toLocaleString('en-US')).replace('{d}',days)):W('pick-bike-dates',th?'เลือกรถและวันที่ แล้วเรายืนยันราคาให้ทาง WhatsApp':'Pick your bike and dates: we confirm the price on WhatsApp.');}
  f.addEventListener('change',up); up();
})();
/* Phone menu like MCRB: "About" opens and closes with a chevron button (developer, 9 Dec 2026). */
(function(){
  document.querySelectorAll('#rasb-nav .nav__dd').forEach(function(dd){
    var a=dd.querySelector('a'); if(!a){return;}
    a.innerHTML=a.innerHTML.replace(/\s*▾\s*$/,' <span class="nav__caret">▾</span>');
    var b=document.createElement('button'); b.type='button'; b.className='nav__chev'; b.setAttribute('aria-expanded','false'); b.setAttribute('aria-label','Open the '+a.textContent.replace('▾','').trim()+' menu');
    b.innerHTML='<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    b.addEventListener('click',function(){var o=dd.classList.toggle('is-open'); b.setAttribute('aria-expanded',o?'true':'false');});
    a.insertAdjacentElement('afterend',b);
  });
})();
/* Click-to-play videos on other pages (plain pages, 0.13.3): the board's video script runs on the homepage only. */
(function(){
if(document.getElementById('tabs')){return;}
document.querySelectorAll('.video[data-yt]').forEach(function(v){v.addEventListener('click',function(){if(v.querySelector('iframe')){return;}var f=document.createElement('iframe');f.src='https://www.youtube-nocookie.com/embed/'+v.getAttribute('data-yt')+'?autoplay=1';f.allow='autoplay; encrypted-media';f.allowFullscreen=true;f.title=v.getAttribute('aria-label')||v.textContent.trim();f.style.cssText='position:absolute;inset:0;width:100%;height:100%;border:0;z-index:2';v.appendChild(f);});});
})();
/* Thai hero headline (the client's wording, 11 Dec 2026): line breaks only between "ร้านเช่าสกู๊ตเตอร์" · "อันดับ 1" · "ในกรุงเทพฯ" (0.15.8). Text unchanged. */
(function(){
if(!/^th/i.test(document.documentElement.lang||'')){return;}
var h=document.querySelector('.hero2__text h1'); if(!h){return;}
var m=h.textContent.trim().match(/^(.+?)(อันดับ\s*1)(\s*)(ใน.+)$/); if(!m){return;}
var sp=function(s){var x=document.createElement('span');x.style.whiteSpace='nowrap';x.textContent=s;return x;};
h.textContent=''; h.append(sp(m[1]),document.createElement('wbr'),sp(m[2]),m[3]||' ',sp(m[4]));
})();
/* Google maps show by themselves (client, 22 Dec 2026, 0.15.55): the page opens with the light "Show the map" box, and the
   real map replaces it after the page has loaded, when the visitor is close to it. A click still works before that. */
(function(){
function show(b){if(!b.isConnected){return;}
var f=document.createElement('iframe');f.src=b.getAttribute('data-src');f.title=b.getAttribute('data-title')||'Map';f.setAttribute('style',b.getAttribute('style')||'');f.style.border='0';f.style.width='100%';f.style.display='block';if(!f.style.height){f.style.height='100%';}f.referrerPolicy='no-referrer-when-downgrade';f.allowFullscreen=true;b.replaceWith(f);}
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.map-click');if(b){show(b);}});
function watch(){if(!('IntersectionObserver' in window)){return;}
var o=new IntersectionObserver(function(l){l.forEach(function(x){if(x.isIntersecting){o.unobserve(x.target);show(x.target);}});},{rootMargin:'200px 0px'});
document.querySelectorAll('.map-click').forEach(function(b){o.observe(b);});}
if(document.readyState==='complete'){watch();}else{window.addEventListener('load',watch);}
})();
