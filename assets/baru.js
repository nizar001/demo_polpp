(function(){
  'use strict';
  var tenang=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $$=function(s,r){return [].slice.call((r||document).querySelectorAll(s))};

  /* sosmed: tombol geser */
  $$('[data-geser]').forEach(function(b){b.addEventListener('click',function(){
    var g=b.parentNode.previousElementSibling;g.scrollBy({left:Number(b.dataset.geser)*g.clientWidth*.8,behavior:tenang?'auto':'smooth'});
  })});

  /* layout animation (FLIP): album bergeser ke posisi baru, bukan meloncat */
  $$('[data-urut]').forEach(function(b){b.addEventListener('click',function(){
    var k=document.querySelector('[data-flip]'),anak=$$(':scope>*',k),kunci=b.dataset.urut;
    var lama=anak.map(function(a){return a.getBoundingClientRect()});
    anak.slice().sort(function(x,y){return kunci==='nama'?x.dataset.nama.localeCompare(y.dataset.nama):y.dataset.tgl.localeCompare(x.dataset.tgl)}).forEach(function(a){k.appendChild(a)});
    $$('[data-urut]').forEach(function(t){t.setAttribute('aria-pressed',String(t===b))});
    if(tenang)return;
    anak.forEach(function(a,i){
      var baru=a.getBoundingClientRect(),dx=lama[i].left-baru.left,dy=lama[i].top-baru.top;
      if(dx||dy)a.animate([{translate:dx+'px '+dy+'px'},{translate:'0 0'}],{duration:600,easing:'cubic-bezier(.34,1.3,.64,1)'});
    });
  })});

  /* pratinjau foto */
  var lb=document.getElementById('lb');
  if(lb&&lb.showModal)$$('[data-foto]').forEach(function(a){a.addEventListener('click',function(e){
    e.preventDefault();var i=a.querySelector('img');lb.querySelector('img').src=a.href;lb.querySelector('img').alt=i.alt;lb.querySelector('p').textContent=i.alt;lb.showModal();
  })});
})();
