(function(){
  'use strict';
  var $=function(s){return document.querySelector(s)},$$=function(s){return [].slice.call(document.querySelectorAll(s))};
  var data=JSON.parse(($('#cvData')||{}).textContent||'[]');
  if(!window.L||!$('#cvMap'))return;
  var cam='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="13" height="10" rx="2"/><path d="M16 11l5-3v8l-5-3z"/></svg>';
  var esc=function(s){return String(s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})};

  /* ---- peta ---- */
  var map=L.map('cvMap',{zoomControl:false}).fitBounds([[-6.62,108.05],[-7.08,108.45]]);
  L.control.zoom({position:'topright'}).addTo(map);
  var base={
    peta:L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',{maxZoom:19,attribution:'Peta &copy; Esri, OpenStreetMap'}),
    satelit:L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',{maxZoom:19,attribution:'Citra &copy; Esri'})
  };
  base.peta.addTo(map);
  $$('.cv-style button').forEach(function(b){b.addEventListener('click',function(){
    $$('.cv-style button').forEach(function(x){x.classList.toggle('on',x===b)});
    Object.keys(base).forEach(function(k){map.removeLayer(base[k])});base[b.dataset.s].addTo(map);
  })});

  data.forEach(function(c){
    c.m=L.marker([c.lat,c.lng],{title:c.nama,icon:L.divIcon({className:'cv-pin'+(c.aktif?'':' off'),html:cam,iconSize:[34,34]})})
      .addTo(map).on('click',function(){buka(c)});
  });

  /* ---- daftar + filter ---- */
  var f={kec:'',q:'',st:''};
  function render(){
    var q=f.q.toLowerCase(),n=0,html='';
    data.forEach(function(c){
      var ok=(!f.kec||c.kec===f.kec)&&(!q||(c.nama+' '+c.kec).toLowerCase().indexOf(q)>-1)&&(f.st===''||String(+c.aktif)===f.st);
      if(ok){n++;html+='<li><button type="button" data-id="'+esc(c.id)+'" class="'+(c.aktif?'':'off')+'"><span class="ib">'+cam+'</span><span><b>'+esc(c.nama)+'</b><small>Kec. '+esc(c.kec)+'</small></span><span class="st">'+(c.aktif?'Aktif':'Belum aktif')+'</span></button></li>';map.addLayer(c.m)}
      else map.removeLayer(c.m);
    });
    $('#cvList').innerHTML=html||'<li class="cv-empty">Tidak ada titik yang cocok. Ubah kecamatan atau kata kunci.</li>';
    $('#cvCount').textContent='Menampilkan '+n+' titik CCTV';
  }
  $('#cvKec').addEventListener('change',function(){f.kec=this.value;render()});
  $('#cvQ').addEventListener('input',function(){f.q=this.value;render()});
  $$('.cv-tabs button').forEach(function(b){b.addEventListener('click',function(){
    $$('.cv-tabs button').forEach(function(x){x.classList.toggle('on',x===b)});f.st=b.dataset.f;render();
  })});
  $('#cvList').addEventListener('click',function(e){
    var b=e.target.closest('button[data-id]');if(!b)return;
    var c=data.filter(function(x){return x.id===b.dataset.id})[0];
    if(c){map.flyTo([c.lat,c.lng],16,{duration:.8});buka(c)}
  });
  $('#cvFold').addEventListener('click',function(){$('#cvSide').classList.toggle('fold')});
  render();

  /* ---- pemutar ---- */
  var dlg=$('#cvDlg'),view=$('#cvView'),hls=null,tick=null;
  function stop(){if(hls){hls.destroy();hls=null}clearInterval(tick);view.innerHTML=''}
  function pesan(j,t){view.innerHTML='<p><b>'+j+'</b>'+t+'</p>'}
  function buka(c){
    stop();$('#cvT').textContent=c.nama;$('#cvK').textContent='Kecamatan '+c.kec;
    if(!c.aktif)pesan('Belum terhubung','Siaran kamera ini belum tersedia untuk publik.');
    else if(c.tipe==='iframe')view.innerHTML='<iframe src="'+esc(c.stream)+'" title="'+esc(c.nama)+'" allow="autoplay; fullscreen" allowfullscreen></iframe>';
    else if(c.tipe==='gambar'){var img=new Image();img.alt='Tangkapan kamera '+c.nama;view.appendChild(img);
      var muat=function(){img.src=c.stream+(c.stream.indexOf('?')>-1?'&':'?')+'t='+Date.now()};muat();tick=setInterval(muat,5000);
      img.onerror=function(){pesan('Siaran terputus','Kamera tidak merespons. Coba lagi beberapa saat.')}}
    else putar(c.stream);
    if(dlg.showModal)dlg.showModal();else dlg.setAttribute('open','');
  }
  function putar(src){
    var v=document.createElement('video');v.muted=true;v.autoplay=true;v.playsInline=true;v.controls=true;view.appendChild(v);
    var gagal=function(){pesan('Siaran terputus','Kamera tidak merespons. Coba lagi beberapa saat.')};
    if(v.canPlayType('application/vnd.apple.mpegurl')){v.src=src;v.onerror=gagal;return}
    var go=function(){if(!window.Hls||!Hls.isSupported())return gagal();hls=new Hls();hls.loadSource(src);hls.attachMedia(v);
      hls.on(Hls.Events.ERROR,function(_,d){if(d.fatal)gagal()})};
    if(window.Hls)return go();
    var s=document.createElement('script');s.src='https://cdn.jsdelivr.net/npm/hls.js@1.5.13/dist/hls.min.js';s.onload=go;s.onerror=gagal;document.head.appendChild(s);
  }
  dlg.addEventListener('close',stop);
  $('#cvX').addEventListener('click',function(){dlg.close()});
  dlg.addEventListener('click',function(e){if(e.target===dlg)dlg.close()});
  var bk=$('#cvBack');
  if(bk)bk.addEventListener('click',function(e){
    try{if(history.length>1&&document.referrer&&new URL(document.referrer).origin===location.origin){e.preventDefault();history.back()}}catch(x){}
  });
})();
