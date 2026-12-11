(function(){
  'use strict';
  var dlg=document.getElementById('pd');if(!dlg||!dlg.showModal)return;
  var $=function(id){return document.getElementById(id)};
  function txt(id,v,wrap){var el=$(id);el.textContent=v||'';if(wrap)$(wrap).hidden=!v}
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-open]');
    if(b&&!b.closest('dialog')){
      var d=b.dataset;
      txt('pdNama',d.nama);txt('pdJab',d.jabatan);txt('pdPk',d.pangkat,'pdPkW');txt('pdPd',d.pendidikan,'pdPdW');txt('pdBio',d.bio);
      var u=$('pdUnit');u.textContent=d.unit||'';u.className='pd-unit'+(d.unit==='Damkar'?' dk':'');
      var ph=$('pdPh');ph.textContent='';
      if(d.foto){var im=new Image();im.src=d.foto;im.alt='Foto '+d.nama;ph.appendChild(im)}
      else{var s=document.createElement('b');s.textContent=d.ini||'';ph.appendChild(s)}
      dlg.showModal();return;
    }
    if(e.target===dlg)dlg.close();   // klik latar gelap = tutup
  });
})();
