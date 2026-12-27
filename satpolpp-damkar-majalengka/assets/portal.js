(function(){
  'use strict';
  var $=function(s,r){return (r||document).querySelector(s)},$$=function(s,r){return [].slice.call((r||document).querySelectorAll(s))};

  /* ---- navigasi: sembunyikan baris "Siaga 24 jam" saat halaman digulir ---- */
  var gn=$('#gnav');
  if(gn){var gs=function(){gn.classList.toggle('scrolled',(window.scrollY||0)>40)};addEventListener('scroll',gs,{passive:true});gs()}

  /* ---- menu mobile ---- */
  var nt=$('#nt');
  $$('.links a').forEach(function(a){a.addEventListener('click',function(){if(nt)nt.checked=false})});

  /* ---- animasi muncul saat di-scroll: GSAP + ScrollTrigger, cadangan IntersectionObserver ---- */
  var rs=$$('[data-r]');
  var G=window.gsap,ST=window.ScrollTrigger;
  var calm=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
  clearTimeout(window.__csT);
  if(G&&ST&&!calm){
    G.registerPlugin(ST);
    rs.forEach(function(el){
      el.style.transition='none';el.classList.add('in');
      G.fromTo(el,{autoAlpha:0,y:34},{autoAlpha:1,y:0,duration:1,ease:'power3.out',
        delay:parseFloat(getComputedStyle(el).getPropertyValue('--d'))||0,
        scrollTrigger:{trigger:el,start:'top 88%',once:true}});
    });

    /* Tombol Hubungi CS: satu momen masuk yang terarah */
    $$('[data-cs]').forEach(function(band){
      var cards=$$('.cs-card',band);
      G.timeline({scrollTrigger:{trigger:band,start:'top 88%',once:true}})
        .fromTo(cards,{autoAlpha:0,y:48,scale:.96},{autoAlpha:1,y:0,scale:1,duration:.9,ease:'power4.out',stagger:.12})
        .from($$('.cs-ln',band),{yPercent:110,duration:.7,ease:'power3.out',stagger:.12},'-=.65')
        .from($$('.cs-ic',band),{scale:0,rotation:-35,duration:.6,ease:'back.out(2.2)',stagger:.12},'-=.45')
        .fromTo($$('.cs-ring',band),{scale:1,opacity:.85},{scale:1.75,opacity:0,duration:1.1,ease:'power2.out',stagger:.12,repeat:1,repeatDelay:.25},'-=.15');
      cards.forEach(function(c){
        var ic=$('.cs-ic',c);
        var on=function(){G.to(c,{y:-4,duration:.35,ease:'power2.out'});G.to(ic,{rotation:-12,scale:1.08,duration:.4,ease:'back.out(3)'})};
        var off=function(){G.to(c,{y:0,duration:.4,ease:'power2.out'});G.to(ic,{rotation:0,scale:1,duration:.4,ease:'power2.out'})};
        c.addEventListener('mouseenter',on);c.addEventListener('mouseleave',off);
        c.addEventListener('focus',on);c.addEventListener('blur',off);
      });
    });
  }else{
    document.documentElement.classList.add('no-gsap');
    if('IntersectionObserver' in window){
    var ro=new IntersectionObserver(function(en){en.forEach(function(x){if(x.isIntersecting){x.target.classList.add('in');ro.unobserve(x.target)}})},{threshold:.12,rootMargin:'0px 0px -6% 0px'});
    rs.forEach(function(el){ro.observe(el)});
  }else rs.forEach(function(el){el.classList.add('in')});
  }

  /* ---- hitung naik untuk angka statistik ---- */
  var els=$$('[data-count]');
  function run(el){
    var to=parseInt(el.dataset.count,10)||0,t0=performance.now(),d=1400;
    (function f(t){var p=Math.min(1,(t-t0)/d);el.textContent=Math.round(to*(1-Math.pow(1-p,4))).toLocaleString('id-ID');if(p<1)requestAnimationFrame(f)})(t0);
  }
  if(!('IntersectionObserver' in window)){els.forEach(function(el){el.textContent=el.dataset.count})}
  else{
    var io=new IntersectionObserver(function(en){en.forEach(function(x){if(!x.isIntersecting)return;io.unobserve(x.target);run(x.target)})},{threshold:.5});
    els.forEach(function(el){io.observe(el)});
  }

  /* ---- cuaca ---- */
  var btn=$('#wxBtn'),panel=$('#wxPanel');
  if(!btn||!panel)return;

  function icon(k,night){
    var id='g'+Math.random().toString(36).slice(2,7);
    var defs='<defs><linearGradient id="'+id+'c" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#cfd8e6"/></linearGradient>'+
      '<linearGradient id="'+id+'d" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#9aa6ba"/><stop offset="1" stop-color="#6b788f"/></linearGradient>'+
      '<radialGradient id="'+id+'s" cx=".4" cy=".35" r=".8"><stop offset="0" stop-color="#ffe27a"/><stop offset="1" stop-color="#f5a623"/></radialGradient>'+
      '<linearGradient id="'+id+'m" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f4f1de"/><stop offset="1" stop-color="#c9c6b0"/></linearGradient></defs>';
    var sun='<g><circle cx="26" cy="26" r="11" fill="url(#'+id+'s)"/><g stroke="#f7b733" stroke-width="3" stroke-linecap="round"><path d="M26 6v4M26 42v4M6 26h4M42 26h4M11.9 11.9l2.8 2.8M37.3 37.3l2.8 2.8M11.9 40.1l2.8-2.8M37.3 14.7l2.8-2.8"/></g></g>';
    var moon='<path d="M34 8a16 16 0 1 0 14 23A13 13 0 0 1 34 8z" transform="translate(-14 2) scale(.95)" fill="url(#'+id+'m)"/>';
    function cloud(f,dx,dy,s){return '<g transform="translate('+(dx||0)+' '+(dy||0)+') scale('+(s||1)+')" fill="url(#'+id+f+')"><circle cx="24" cy="42" r="10"/><circle cx="37" cy="35" r="13"/><circle cx="49" cy="43" r="9"/><rect x="16" y="42" width="41" height="10" rx="5"/></g>'}
    var body='';
    switch(k){
      case 'cerah':body=night?moon:sun;body='<g transform="translate(6 6) scale(1.12)">'+body+'</g>';break;
      case 'cerah-berawan':body=(night?'<g transform="translate(-4 -2)">'+moon+'</g>':'<g transform="translate(-4 -4) scale(.9)">'+sun+'</g>')+cloud('c',2,2,.92);break;
      case 'mendung':body=cloud('d',-4,-6,.8)+cloud('c',2,2,.92);break;
      case 'hujan':body=cloud('d',0,-6,.95)+'<g stroke="#5fb3ff" stroke-width="3.2" stroke-linecap="round"><path d="M24 50l-3 8M35 50l-3 8M46 50l-3 8"/></g>';break;
      case 'petir':body=cloud('d',0,-8,.95)+'<path d="M36 44l-8 12h7l-3 8 11-14h-7z" fill="#ffd04a"/>';break;
      case 'kabut':body=cloud('c',0,-6,.95)+'<g stroke="#cfd8e6" stroke-width="3.2" stroke-linecap="round"><path d="M16 54h34M22 60h30"/></g>';break;
      default:body=cloud('c',0,2,1);
    }
    return '<svg viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'+defs+body+'</svg>';
  }

  function fmtDate(){
    try{return new Date().toLocaleDateString('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric',timeZone:'Asia/Jakarta'})}catch(e){return ''}
  }
  function set(id,v){var e=document.getElementById(id);if(e)e.textContent=v}
  function html(id,v){var e=document.getElementById(id);if(e)e.innerHTML=v}

  function render(d){
    var n=d.now;
    set('wxChipT',n.t+'°');html('wxChipIc',icon(n.jenis,n.malam));
    set('wxTemp',n.t);set('wxDesc',n.teks);html('wxIc',icon(n.jenis,n.malam));
    set('wxLoc',d.lokasi||'Majalengka');set('wxDate',fmtDate());
    set('wxHu',n.hu+'%');set('wxWs',Math.round(n.ws)+' km/jam');set('wxWd',n.wd);
    var li=(d.jam||[]).map(function(s,i){
      return '<li'+(i===0?' class="now"':'')+'><span class="hi">'+icon(s.jenis,s.malam)+'</span><span class="tm">'+s.jam+' WIB<span class="ds">'+s.teks+'</span></span><span class="rt">'+s.t+'° <i>/ '+s.hu+'%</i></span></li>';
    }).join('');
    html('wxList',li);
    set('wxSrc','Sumber data: '+d.sumber+(d.basi?' (data tersimpan)':''));
    btn.hidden=false;
  }

  fetch(document.body.dataset.wx||'cuaca.php',{credentials:'same-origin'}).then(function(r){return r.ok?r.json():Promise.reject()}).then(function(d){if(d&&d.ok)render(d)}).catch(function(){});

  function toggle(open){
    var o=open===undefined?!panel.classList.contains('open'):open;
    panel.classList.toggle('open',o);btn.setAttribute('aria-expanded',o);
    if(o){panel.hidden=false}
  }
  btn.addEventListener('click',function(e){e.stopPropagation();toggle()});
  $('#wxClose').addEventListener('click',function(){toggle(false)});
  document.addEventListener('click',function(e){if(panel.classList.contains('open')&&!panel.contains(e.target)&&!btn.contains(e.target))toggle(false)});
  document.addEventListener('keydown',function(e){if(e.key==='Escape')toggle(false)});
  window.__wxIcon=icon;
})();
