(function(){
  'use strict';
  var auth=document.getElementById('auth');if(!auth)return;
  var $$=function(s,r){return [].slice.call((r||document).querySelectorAll(s))};
  var reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
  var mobile=function(){return window.matchMedia('(max-width:780px)').matches};
  var busy=false;

  /* ---- cegah isi otomatis: kolom baru aktif (tidak readonly) hanya saat disentuh/fokus ---- */
  $$('[data-fresh]').forEach(function(i){
    var free=function(){i.removeAttribute('readonly')};
    i.addEventListener('focus',free);i.addEventListener('pointerdown',free);i.addEventListener('keydown',free,{once:true});
  });
  function bersih(){
    $$('form',auth).forEach(function(f){f.querySelectorAll('input[name=usr],input[name=idn],input[name=pwd]').forEach(function(i){i.value='';i.setAttribute('readonly','')});
      var s=f.querySelector('select');if(s)s.selectedIndex=0});
  }
  /* tombol Kembali / bfcache tidak boleh memulihkan isian lama */
  addEventListener('pageshow',function(e){if(e.persisted)bersih()});
  // Browser kadang mengisi setelah halaman dimuat: kosongkan jika bukan hasil ketikan pengguna.
  setTimeout(function(){$$('input[name=usr],input[name=idn],input[name=pwd]',auth).forEach(function(i){if(i.hasAttribute('readonly')&&i.value)i.value=''})},350);
  setTimeout(function(){$$('input[name=usr],input[name=idn],input[name=pwd]',auth).forEach(function(i){if(i.hasAttribute('readonly')&&i.value)i.value=''})},1200);

  /* ---- lihat / sembunyikan kata sandi ---- */
  $$('[data-eye]').forEach(function(b){
    b.addEventListener('click',function(){
      var inp=b.parentNode.querySelector('input');if(!inp)return;
      var show=inp.type==='password';inp.type=show?'text':'password';
      b.setAttribute('aria-pressed',show?'true':'false');
      b.setAttribute('aria-label',show?'Sembunyikan kata sandi':'Tampilkan kata sandi');
    });
  });

  /* ---- peralihan Masuk <-> Daftar: bentuk biru berputar 360 derajat sambil pindah sisi (tanpa muat ulang) ---- */
  var G=window.gsap,blob=auth.querySelector('.blob'),pn=auth.querySelector('.pn');
  var S=760;
  function mode(){return auth.getAttribute('data-mode')}
  function fokus(){
    var p=mode()==='register'?'#paneReg':'#paneLogin';
    var f=auth.querySelector(p+' input[name=usr]');if(f){try{f.focus({preventScroll:true})}catch(e){f.focus()}}
  }
  function aturInert(){
    var reg=mode()==='register';
    [['#paneLogin',reg],['#paneReg',!reg]].forEach(function(x){
      var el=auth.querySelector(x[0]);if(!el)return;
      if(x[1]){el.setAttribute('aria-hidden','true');el.setAttribute('inert','')}else{el.removeAttribute('aria-hidden');el.removeAttribute('inert')}
    });
  }
  /* posisi akhir bentuk biru untuk tiap mode (px relatif ke kiri-atas kartu) */
  function target(m){
    var W=auth.offsetWidth,H=auth.offsetHeight;
    if(mobile()){var s=Math.max(600,W*1.7);return {w:s,h:s,x:(W-s)/2,y:(pn?pn.offsetHeight:260)-s}}
    return {w:S,h:S,x:m==='register'?W*0.58:W*0.42-S,y:(H-S)/2};
  }
  function taruh(m){
    if(!G||!blob)return;
    var t=target(m);
    G.set(blob,{width:t.w,height:t.h,x:t.x,y:t.y,left:0,top:0});
  }
  if(G&&blob){auth.classList.add('js-on');taruh(mode());
    var rz;addEventListener('resize',function(){clearTimeout(rz);rz=setTimeout(function(){if(!busy)taruh(mode())},120)});
  }
  function ke(m){
    if(busy||mode()===m)return;
    history.replaceState(null,'',m==='register'?'?mode=daftar':location.pathname);
    $$('.msg',auth).forEach(function(x){x.remove()});
    if(reduce||!G||!blob){auth.setAttribute('data-mode',m);aturInert();taruh(m);fokus();return}
    busy=true;
    var reg=m==='register',t=target(m);
    var keluar=auth.querySelectorAll(reg?'.pn-login,#paneLogin':'.pn-reg,#paneReg');
    var tl=G.timeline({defaults:{ease:'power2.inOut'},onComplete:function(){busy=false;G.set(auth.querySelectorAll('.pn-copy,.fp'),{clearProps:'all'});fokus()}});
    // isi lama memudar, bentuk biru berputar penuh dan pindah, lalu isi baru muncul
    tl.to(keluar,{autoAlpha:0,y:-14,duration:.28,ease:'power1.in'},0);
    tl.to(blob,{x:t.x,y:t.y,rotation:'+='+(reg?360:-360),duration:1.25,ease:'power3.inOut'},0.05);
    tl.to(blob,{scale:1.14,duration:.62,yoyo:true,repeat:1,ease:'sine.inOut'},0.05);
    tl.to(blob,{borderRadius:'55% 45% 40% 60% / 50% 58% 42% 50%',duration:.62,yoyo:true,repeat:1,ease:'sine.inOut'},0.05);
    tl.add(function(){
      auth.setAttribute('data-mode',m);aturInert();
      var masuk=auth.querySelectorAll(reg?'.pn-reg,#paneReg':'.pn-login,#paneLogin');
      G.fromTo(masuk,{autoAlpha:0,y:18},{autoAlpha:1,y:0,duration:.5,stagger:.06,ease:'power2.out',clearProps:'opacity,visibility'});
    },0.85);
  }
  $$('[data-to]',auth).forEach(function(a){a.addEventListener('click',function(e){e.preventDefault();ke(a.getAttribute('data-to'))})});
  aturInert();
})();
