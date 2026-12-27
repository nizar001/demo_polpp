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
    $$('form',auth).forEach(function(f){f.querySelectorAll('#paneLogin input[name=usr],#paneLogin input[name=idn],input[name=pwd]').forEach(function(i){i.value='';i.setAttribute('readonly','')});
      var s=f.querySelector('select');if(s)s.selectedIndex=0});
  }
  /* tombol Kembali / bfcache tidak boleh memulihkan isian lama */
  addEventListener('pageshow',function(e){if(e.persisted){bersih();auth.classList.remove('leaving');$$('form',auth).forEach(function(f){delete f.dataset.go});$$('.go',auth).forEach(function(g){g.classList.remove('morph')})}});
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

  /* ---- mode siang / malam (kunci sama dengan panel admin) ---- */
  var tm=document.getElementById('tm');
  if(tm)tm.addEventListener('click',function(){
    var d=document.documentElement,n=d.getAttribute('data-theme')==='dark'?'light':'dark';
    var go=function(){d.setAttribute('data-theme',n);try{localStorage.setItem('adm-theme',n)}catch(e){}};
    if(document.startViewTransition&&!reduce){var vt=document.startViewTransition(go);vt.ready.then(function(){document.documentElement.animate({clipPath:['inset(0 100% 0 0)','inset(0 0 0 0)']},{duration:700,easing:'cubic-bezier(.65,0,.2,1)',pseudoElement:'::view-transition-new(root)'})}).catch(function(){})}else go();
  });

  /* ---- carousel tagline ---- */
  var sl=$$('.slides p',auth),dt=$$('.sdots i',auth),si=0;
  if(sl.length>1&&!reduce)setInterval(function(){
    sl[si].classList.remove('on');dt[si].classList.remove('on');
    si=(si+1)%sl.length;sl[si].classList.add('on');dt[si].classList.add('on');
  },3800);

  /* ---- peralihan Masuk <-> Daftar tanpa muat ulang ---- */
  function mode(){return auth.getAttribute('data-mode')}
  function aturInert(){
    var reg=mode()==='register';
    [['#paneLogin',reg],['#paneReg',!reg]].forEach(function(x){
      var el=auth.querySelector(x[0]);if(!el)return;
      if(x[1]){el.setAttribute('aria-hidden','true');el.setAttribute('inert','')}else{el.removeAttribute('aria-hidden');el.removeAttribute('inert')}
    });
  }
  function ke(m){
    if(busy||mode()===m)return;
    history.replaceState(null,'',m==='register'?'?mode=daftar':location.pathname);
    $$('.msg',auth).forEach(function(x){x.remove()});
    var apply=function(){auth.setAttribute('data-mode',m);aturInert();
      var f=auth.querySelector((m==='register'?'#paneReg':'#paneLogin')+' input[name=usr]');if(f){try{f.focus({preventScroll:true})}catch(e){}}};
    if(reduce){apply();return}
    busy=true;auth.classList.add('swap');
    setTimeout(function(){apply();auth.classList.remove('swap');busy=false},260);
  }
  $$('[data-to]',auth).forEach(function(a){a.addEventListener('click',function(e){e.preventDefault();ke(a.getAttribute('data-to'))})});
  aturInert();

  /* ---- tahap demi tahap + foto ---- */
  $$('form[data-tahap]').forEach(function(f){
    var bagian=$$('.langkah',f),titik=$$('.tahap li',f),go=f.querySelector('.go'),kini=0,akhir=go.textContent;
    var nav=document.createElement('button');nav.type='button';nav.className='alt balik';nav.textContent='Kembali';
    go.after(nav);f.classList.add('bertahap');
    function tampil(n){
      var tinggi=f.offsetHeight;kini=n;
      bagian.forEach(function(b,i){b.hidden=i!==n});
      titik.forEach(function(t,i){t.classList.toggle('on',i===n);t.classList.toggle('lewat',i<n);if(i===n)t.setAttribute('aria-current','step');else t.removeAttribute('aria-current')});
      nav.hidden=n===0;go.textContent=n===bagian.length-1?akhir:'Lanjut';
      /* layout animation: tinggi kartu bergeser halus, bukan meloncat */
      if(!reduce&&tinggi&&f.animate)f.animate([{height:tinggi+'px'},{height:f.offsetHeight+'px'}],{duration:420,easing:'cubic-bezier(.2,.8,.2,1)'});
    }
    function sah(b){var salah=$$('input',b).filter(function(i){return !i.checkValidity()})[0];if(salah){salah.reportValidity();return false}return true}
    f.noValidate=true;
    f.addEventListener('submit',function(e){
      if(f.dataset.go==='1')return;
      if(!sah(bagian[kini])){e.preventDefault();return}
      if(kini<bagian.length-1){e.preventDefault();tampil(kini+1);var i=bagian[kini].querySelector('input');if(i)i.focus({preventScroll:true});return}
      for(var n=0;n<bagian.length;n++)if($$('input',bagian[n]).some(function(i){return !i.checkValidity()})){e.preventDefault();tampil(n);sah(bagian[n]);return}
      /* kotak robot Google harus dicentang dulu, supaya foto tidak hilang karena halaman dimuat ulang */
      var kotak=bagian[kini].querySelector('.g-recaptcha'),jawab=kotak&&kotak.querySelector('[name=g-recaptcha-response]');
      if(jawab&&!jawab.value){e.preventDefault();if(!kotak.querySelector('.msg')){var p=document.createElement('p');p.className='msg err';p.setAttribute('role','alert');p.textContent='Centang \u201cSaya bukan robot\u201d dulu.';kotak.appendChild(p)}}
    });
    nav.addEventListener('click',function(){tampil(kini-1)});
    tampil(0);
  });

  $$('[data-kamera]').forEach(function(k){
    var inp=k.querySelector('input[type=file]'),img=k.querySelector('.pratinjau'),vid=k.querySelector('video'),buka=k.querySelector('.kam-buka'),ambil=k.querySelector('.kam-ambil'),aliran=null;
    function mati(){if(aliran)aliran.getTracks().forEach(function(t){t.stop()});aliran=null;vid.hidden=true;ambil.hidden=true}
    var wajah=k.dataset.kamera==='user',urut=0,hasil=document.createElement('p');hasil.className='hasil-wajah';hasil.setAttribute('role','status');img.after(hasil);
    function periksa(berkas){
      if(!wajah||!window.cekWajah)return;
      var n=++urut;inp.setCustomValidity('Tunggu, wajah sedang diperiksa.');hasil.textContent='Memeriksa wajah…';hasil.className='hasil-wajah';
      window.cekWajah(berkas).then(function(ada){
        if(n!==urut)return;
        inp.setCustomValidity(ada===false?'Wajah belum terlihat. Ambil ulang foto menghadap depan dengan cahaya cukup.':'');
        hasil.textContent=ada===false?inp.validationMessage:(ada?'Wajah terdeteksi.':'');
        hasil.className='hasil-wajah'+(ada===false?' gagal':'');
      });
    }
    function pasang(berkas){try{var dt=new DataTransfer();dt.items.add(berkas);inp.files=dt.files}catch(e){}img.src=URL.createObjectURL(berkas);img.hidden=false;periksa(berkas)}
    function kecilkan(sumber,w,h){
      var s=Math.min(1,1280/Math.max(w,h)),c=document.createElement('canvas');c.width=w*s;c.height=h*s;c.getContext('2d').drawImage(sumber,0,0,c.width,c.height);
      c.toBlob(function(b){if(b)pasang(new File([b],'foto.jpg',{type:'image/jpeg'}))},'image/jpeg',.85);
    }
    inp.addEventListener('change',function(){
      var f=inp.files[0];if(!f){img.hidden=true;urut++;inp.setCustomValidity('');hasil.textContent='';return}
      periksa(f);img.src=URL.createObjectURL(f);img.hidden=false;
      var x=new Image();x.onload=function(){if(Math.max(x.width,x.height)>1280||f.size>1500000)kecilkan(x,x.width,x.height)};x.src=img.src;
    });
    if(navigator.mediaDevices&&navigator.mediaDevices.getUserMedia)buka.hidden=false;
    buka.addEventListener('click',function(){
      navigator.mediaDevices.getUserMedia({video:{facingMode:k.dataset.kamera},audio:false}).then(function(a){aliran=a;vid.srcObject=a;vid.hidden=false;ambil.hidden=false;img.hidden=true;return vid.play()})
        .catch(function(){buka.textContent='Kamera tidak bisa dibuka. Pilih berkas di atas.'});
    });
    ambil.addEventListener('click',function(){if(vid.videoWidth){kecilkan(vid,vid.videoWidth,vid.videoHeight);mati()}});
    addEventListener('pagehide',mati);
  });

  /* ---- kirim: panel biru melebar dulu (animasi masuk), lalu form dikirim ---- */
  $$('form',auth).forEach(function(f){
    f.addEventListener('submit',function(e){
      if(e.defaultPrevented||f.dataset.go==='1'||reduce||!f.checkValidity())return;
      e.preventDefault();
      try{sessionStorage.setItem('adm-intro','1')}catch(x){}
      var tombol=f.querySelector('.go');if(tombol)tombol.classList.add('morph');
      setTimeout(function(){auth.classList.add('leaving')},420);
      setTimeout(function(){f.dataset.go='1';f.requestSubmit?f.requestSubmit():f.submit()},900);
    });
  });
  // gagal masuk -> halaman dimuat ulang oleh server; bersihkan penanda agar tidak tampil animasi sia-sia
  if(document.querySelector('.msg[role=alert]')){try{sessionStorage.removeItem('adm-intro')}catch(x){}}
})();
