/* Cek "ada wajah atau tidak" di peramban (pico.js). Tidak mengenali orang dan bisa dilewati,
   jadi Admin Utama tetap memeriksa foto. Bila pustaka gagal dimuat, foto diterima apa adanya. */
(function(){
  var dasar=document.currentScript.src.replace(/wajah\.js.*$/,''),siap=null;
  function muat(){
    if(siap)return siap;
    var skrip=new Promise(function(ok,gagal){var s=document.createElement('script');s.src=dasar+'vendor/pico.js';s.onload=ok;s.onerror=gagal;document.head.appendChild(s)});
    var data=fetch(dasar+'vendor/facefinder.bin').then(function(r){if(!r.ok)throw 0;return r.arrayBuffer()});
    siap=Promise.all([skrip,data]).then(function(h){return window.pico.unpack_cascade(new Int8Array(h[1]))});
    siap.catch(function(){siap=null});
    return siap;
  }
  /* true = ada wajah, false = tidak ada, null = tidak bisa diperiksa */
  window.cekWajah=function(berkas){
    return muat().then(function(cari){
      return new Promise(function(ok){
        var img=new Image(),url=URL.createObjectURL(berkas);
        img.onerror=function(){ok(null)};
        img.onload=function(){
          var s=Math.min(1,480/Math.max(img.width,img.height)),c=document.createElement('canvas');
          var w=c.width=Math.round(img.width*s),h=c.height=Math.round(img.height*s),x=c.getContext('2d');
          x.drawImage(img,0,0,w,h);URL.revokeObjectURL(url);
          var p=x.getImageData(0,0,w,h).data,abu=new Uint8Array(w*h);
          for(var i=0;i<w*h;i++)abu[i]=(2*p[4*i]+7*p[4*i+1]+p[4*i+2])/10;
          var d=window.pico.run_cascade({pixels:abu,nrows:h,ncols:w,ldim:w},cari,{shiftfactor:.1,scalefactor:1.1,minsize:Math.round(Math.min(w,h)*.18),maxsize:Math.max(w,h)});
          ok(window.pico.cluster_detections(d,.2).some(function(k){return k[3]>20}));
        };
        img.src=url;
      });
    }).catch(function(){return null});
  };
})();
