<?php
/**
 * FAQ page (/questions-and-answers/) in MCRB's FAQ layout, RASB colours (developer, 9 Dec 2026).
 * HAND-WRITTEN (tools/board-to-theme.py skips it).
 * - Dark hero: breadcrumb, "N answers", the old H1 "Q&A", search box.
 * - Side column: topics with counts, "Still a question?" WhatsApp card, the old video block.
 * - Main column: 3 fact cards, then the questions grouped by topic (01, 02 …), accordions.
 * Questions and answers: inc/faq-board.php (client, 8 Dec 2026: all MRB questions + every old
 * RASB question, old answers word for word). One H1 (the old H1).
 *
 * @package RASB
 */

defined( 'ABSPATH' ) || exit;

$rasb_wa = 'https://wa.me/' . rasb_whatsapp_number();
?>
<!-- PAGE HERO · old H1 "Q&A" -->
<section class="fq-hero">
  <div class="wrap">
    <nav class="fq-crumb" aria-label="Breadcrumb"><a href="<?php echo esc_url( rasb_board_url( 'home' ) ); ?>">Home</a> <span>/</span> <span>FAQ</span></nav>
    <span class="fq-pill"><?php echo (int) rasb_faq_board_count(); ?> answers</span>
    <h1 class="h">Q&amp;A</h1>
    <p class="fq-sub">Everything you need to know before you rent a scooter with us. Can’t find your answer? Message us on WhatsApp.</p>
    <form class="fq-search" role="search" onsubmit="return false">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <label class="screen-reader-text" for="fq-q">Search questions</label>
      <input id="fq-q" type="search" placeholder="Search questions, e.g. &quot;deposit&quot;" autocomplete="off">
      <button type="submit" class="btn btn-blue">Search</button>
    </form>
  </div>
  <span class="fq-mark" aria-hidden="true">?</span>
</section>

<!-- QUESTIONS · MCRB layout -->
<section class="fq-body">
  <div class="wrap fq-grid">
    <aside class="fq-side">
      <?php rasb_faq_board_topic_nav(); ?>
      <div class="fq-ask">
        <h3 class="h">Still a question?</h3>
        <p>Message us on WhatsApp. Our team answers Mon–Sat 10:00–18:00.</p>
        <a class="btn btn-wa" href="<?php echo esc_url( $rasb_wa ); ?>">Ask on WhatsApp</a>
      </div>
    </aside>

    <div class="fq-main">
      <div class="fq-facts">
        <div><span>You need</span><b class="h">Passport copy</b><small>+ the deposit</small></div>
        <div><span>Deposit from</span><b class="h">฿2,000</b><small>back when you return</small></div>
        <div><span>Included</span><b class="h">2 helmets</b><small>kids’ helmets and raincoats on request</small></div>
      </div>
      <?php rasb_faq_board_groups(); ?>
      <div class="fq-video">
        <h2 class="h">How to Rent a Scooter in Bangkok? Watch the video below!</h2>
        <button class="video" data-yt="32gds4Dte5Q" style="background-image:url(https://i.ytimg.com/vi/32gds4Dte5Q/hqdefault.jpg)"><span class="video__play"><svg width="28" height="28" viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></span></button>
      </div>
    </div>
  </div>
</section>

<!-- CALL TO ACTION · sample -->
<section style="padding:20px 0 96px">
  <div class="wrap"><div class="cta2">
    <div style="display:flex;flex-direction:column;gap:8px;max-width:640px"><h2 class="h" style="font-size:52px">Ready to ride Bangkok?</h2><p style="margin:0;color:#E3F0FA;font-size:17px">Tell us the scooter and your dates. We reply on WhatsApp Mon–Sat 10:00–18:00.</p></div>
    <div style="display:flex;gap:12px"><a class="btn btn-wa" href="<?php echo esc_url( $rasb_wa ); ?>">Book on WhatsApp</a><a class="btn btn-line" href="tel:+66905423035">Call us now</a></div>
  </div></div>
</section>
<script>
(function(){
  /* Video: click to play. */
  document.querySelectorAll('.fq-video .video[data-yt]').forEach(function(v){v.addEventListener('click',function(){var f=document.createElement('iframe');f.src='https://www.youtube-nocookie.com/embed/'+v.getAttribute('data-yt')+'?autoplay=1';f.allow='autoplay; encrypted-media';f.allowFullscreen=true;f.style.cssText='position:absolute;inset:0;width:100%;height:100%;border:0;z-index:2';v.appendChild(f);});});
  /* Search: shows only the questions with the words typed. */
  var q=document.getElementById('fq-q'), none=document.querySelector('.fq-none');
  function run(){var t=q.value.trim().toLowerCase(), hit=0;
    document.querySelectorAll('.fq-group').forEach(function(g){var n=0;
      g.querySelectorAll('details.fq').forEach(function(d){var ok=!t||d.textContent.toLowerCase().indexOf(t)>-1; d.hidden=!ok; if(ok){n++; if(t){d.open=true;}}});
      g.hidden=!n; hit+=n;});
    if(none){none.hidden=hit>0;}}
  if(q){q.addEventListener('input',run); q.form.addEventListener('submit',function(){run(); var g=document.querySelector('.fq-group:not([hidden])'); if(g){g.scrollIntoView({behavior:'smooth'});}});}
  /* Topics: the one on screen is marked. */
  var links=[].slice.call(document.querySelectorAll('.fq-topics a'));
  if('IntersectionObserver' in window && links.length){var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){links.forEach(function(a){a.setAttribute('aria-current',a.getAttribute('href')==='#'+e.target.id?'true':'false');});}});},{rootMargin:'-30% 0px -60% 0px'});
    document.querySelectorAll('.fq-group').forEach(function(g){io.observe(g);});}
})();
</script>
