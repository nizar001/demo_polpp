(function(){
  'use strict';
  var root=document.documentElement, panel=document.getElementById('accessibilityPanel'), backdrop=document.getElementById('accessibilityBackdrop'), openBtn=document.getElementById('accessibilityOpen'), closeBtn=document.getElementById('accessibilityClose');
  if(!panel||!openBtn||!backdrop)return;
  var key='maj_accessibility_v1';
  var state={font:'100',theme:'light',contrast:'normal',dyslexia:false,spacing:false,lineHeight:false,readingGuide:false,underlineLinks:false,highlightLinks:false,hideImages:false,reduceMotion:false,align:'left'};
  try{var saved=JSON.parse(localStorage.getItem(key)||'null');if(saved&&typeof saved==='object')state=Object.assign(state,saved)}catch(e){}
  var oldFont={normal:'100',small:'90',large:'112',xlarge:'125'};if(oldFont[state.font])state.font=oldFont[state.font];
  var fontSteps=['90','100','112','125','150','175','200'];
  var originalFontSizes=new WeakMap(),scaledTextElements=new Set();
  var classes={dyslexia:'a11y-dyslexia',spacing:'a11y-spacing',lineHeight:'a11y-line-height',readingGuide:'a11y-reading-guide',underlineLinks:'a11y-underline-links',highlightLinks:'a11y-highlight-links',hideImages:'a11y-hide-images',reduceMotion:'a11y-reduce-motion'};
  function persist(){try{localStorage.setItem(key,JSON.stringify(state))}catch(e){}}
  function applyTextScale(){
    scaledTextElements.forEach(function(el){var old=originalFontSizes.get(el);if(old){if(old.value)el.style.setProperty('font-size',old.value,old.priority);else el.style.removeProperty('font-size')}});
    scaledTextElements.clear();
    var factor=(parseInt(state.font,10)||100)/100;
    root.dataset.a11yFont=String(state.font);
    var out=document.getElementById('a11yFontValue'),fontLabel=String(state.font)+'%';if(out&&out.textContent!==fontLabel)out.textContent=fontLabel;
    if(factor===1)return;
    var targets=new Set(),walker=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT),node;
    while((node=walker.nextNode())){if(node.nodeValue&&node.nodeValue.trim()&&node.parentElement)targets.add(node.parentElement)}
    document.querySelectorAll('input,textarea,select,button').forEach(function(el){targets.add(el)});
    var bases=[];targets.forEach(function(el){if(!originalFontSizes.has(el))originalFontSizes.set(el,{value:el.style.getPropertyValue('font-size'),priority:el.style.getPropertyPriority('font-size')});var cs=parseFloat(getComputedStyle(el).fontSize)||16;bases.push([el,cs])});
    bases.forEach(function(pair){pair[0].style.setProperty('font-size',(pair[1]*factor).toFixed(2)+'px','important');scaledTextElements.add(pair[0])});
  }
  function apply(){
    root.classList.remove('a11y-dark','a11y-sepia','a11y-high-contrast','a11y-grayscale','a11y-align-left','a11y-align-center','a11y-align-justify');
    if(state.theme==='dark')root.classList.add('a11y-dark');if(state.theme==='sepia')root.classList.add('a11y-sepia');
    if(state.contrast==='high')root.classList.add('a11y-high-contrast');if(state.contrast==='gray')root.classList.add('a11y-grayscale');if(['left','center','justify'].indexOf(state.align)>=0)root.classList.add('a11y-align-'+state.align);
    Object.keys(classes).forEach(function(k){root.classList.toggle(classes[k],!!state[k])});
    applyTextScale();
    panel.querySelectorAll('[data-a11y]').forEach(function(el){var action=el.getAttribute('data-a11y'),active=false;
      if(action.indexOf('theme-')===0)active=state.theme===action.replace('theme-','');
      else if(action.indexOf('contrast-')===0)active=state.contrast===action.replace('contrast-','');
      else if(action==='grayscale')active=state.contrast==='gray';
      else if(action.indexOf('align-')===0)active=state.align===action.replace('align-','');
      else if(el.type==='checkbox')active=!!state[action];
      if(el.hasAttribute('aria-pressed'))el.setAttribute('aria-pressed',String(active));if(el.type==='checkbox')el.checked=active;
    });
  }
  function show(){panel.hidden=false;backdrop.hidden=false;openBtn.setAttribute('aria-expanded','true');document.body.classList.add('accessibility-open');closeBtn.focus()}
  function hide(){panel.hidden=true;backdrop.hidden=true;openBtn.setAttribute('aria-expanded','false');document.body.classList.remove('accessibility-open');openBtn.focus()}
  openBtn.addEventListener('click',show);closeBtn.addEventListener('click',hide);backdrop.addEventListener('click',hide);
  panel.querySelectorAll('.access-quicklinks a').forEach(function(link){link.addEventListener('click',function(e){var target=document.querySelector(link.getAttribute('href'));if(!target)return;e.preventDefault();hide();target.setAttribute('tabindex','-1');target.focus({preventScroll:true});target.scrollIntoView({behavior:'instant',block:'start'})})});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!panel.hidden)hide();if(e.altKey&&e.shiftKey&&e.key.toLowerCase()==='a'){e.preventDefault();panel.hidden?show():hide()}});
  panel.addEventListener('keydown',function(e){if(e.key!=='Tab')return;var f=panel.querySelectorAll('button:not([disabled]),input:not([disabled]),a[href]');if(!f.length)return;var first=f[0],last=f[f.length-1];if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus()}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus()}});
  panel.querySelectorAll('[data-a11y]').forEach(function(el){el.addEventListener('click',function(){var a=el.getAttribute('data-a11y');if(a==='font-up'){var fi=fontSteps.indexOf(String(state.font));state.font=fontSteps[Math.min(fontSteps.length-1,Math.max(0,fi)+1)]}else if(a==='font-down'){var fi=fontSteps.indexOf(String(state.font));state.font=fontSteps[Math.max(0,Math.max(0,fi)-1)]}else if(a.indexOf('theme-')===0){state.theme=a.replace('theme-','')}else if(a.indexOf('contrast-')===0){state.contrast=a.replace('contrast-','')}else if(a==='grayscale'){state.contrast=state.contrast==='gray'?'normal':'gray'}else if(a.indexOf('align-')===0){state.align=a.replace('align-','')}else if(el.type==='checkbox'){state[a]=el.checked}else{return}apply();persist()})});
  document.getElementById('a11yReset').addEventListener('click',function(){state={font:'100',theme:'light',contrast:'normal',dyslexia:false,spacing:false,lineHeight:false,readingGuide:false,underlineLinks:false,highlightLinks:false,hideImages:false,reduceMotion:false,align:'left'};if(window.speechSynthesis)window.speechSynthesis.cancel();apply();persist()});
  var read=document.getElementById('a11yReadAloud'),stop=document.getElementById('a11yStopReading');
  read.addEventListener('click',function(){if(!('speechSynthesis'in window)||!('SpeechSynthesisUtterance'in window)){alert('Fitur suara belum didukung browser ini.');return}window.speechSynthesis.cancel();var text=(document.querySelector('main')||document.body).innerText.replace(/\s+/g,' ').trim();var utter=new SpeechSynthesisUtterance(text.slice(0,12000));utter.lang='id-ID';utter.rate=.95;window.speechSynthesis.speak(utter)});
  stop.addEventListener('click',function(){if(window.speechSynthesis)window.speechSynthesis.cancel()});
  document.addEventListener('mousemove',function(e){if(state.readingGuide)root.style.setProperty('--reading-y',(e.clientY-18)+'px')},{passive:true});
  var fontObserver=new MutationObserver(function(){if(fontObserver.scheduled)return;fontObserver.scheduled=true;requestAnimationFrame(function(){fontObserver.scheduled=false;applyTextScale()})});
  fontObserver.observe(document.body,{childList:true,subtree:true});
  apply();
})();
