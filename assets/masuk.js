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

  /* ---- peralihan Masuk <-> Daftar: panel menyapu menutup kartu, lalu membuka di sisi seberang ---- */
  function fokus(){
    var p=auth.getAttribute('data-mode')==='register'?'#paneReg':'#paneLogin';
    var f=auth.querySelector(p+' input[name=usr]');if(f){try{f.focus({preventScroll:true})}catch(e){f.focus()}}
  }
  function aturInert(){
    var reg=auth.getAttribute('data-mode')==='register';
    [['#paneLogin',reg],['#paneReg',!reg]].forEach(function(x){
      var el=auth.querySelector(x[0]);if(!el)return;
      if(x[1]){el.setAttribute('aria-hidden','true');el.setAttribute('inert','')}else{el.removeAttribute('aria-hidden');el.removeAttribute('inert')}
    });
  }
  function ke(mode){
    if(busy||auth.getAttribute('data-mode')===mode)return;
    history.replaceState(null,'',mode==='register'?'?mode=daftar':location.pathname);
    $$('.msg',auth).forEach(function(m){m.remove()});
    if(reduce||mobile()){auth.setAttribute('data-mode',mode);aturInert();fokus();return}
    busy=true;auth.classList.add('cover');
    setTimeout(function(){
      auth.setAttribute('data-mode',mode);aturInert();
      requestAnimationFrame(function(){requestAnimationFrame(function(){
        auth.classList.remove('cover');
        setTimeout(function(){busy=false;fokus()},700);
      })});
    },640);
  }
  $$('[data-to]',auth).forEach(function(a){a.addEventListener('click',function(e){e.preventDefault();ke(a.getAttribute('data-to'))})});
  aturInert();
})();
