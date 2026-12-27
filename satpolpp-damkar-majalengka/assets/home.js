(function(){
  'use strict';
  var $ = function(s, r){ return (r || document).querySelector(s); };
  var orb = $('#orb');
  var video = orb && $('.orb-video', orb);

  if (orb && video) {
    var still = $('.orb-still', orb);
    var guard;
    var finish = function(){
      clearTimeout(guard);
      orb.setAttribute('data-state', 'selesai');
    };

    video.muted = true;
    video.defaultMuted = true;
    video.volume = 0;
    video.playsInline = true;

    // MP4 has no alpha channel; key its dark background in a canvas for browsers
    // that cannot play the alpha WebM source.
    var prepareMp4Canvas = function(){
      var canvas = document.createElement('canvas');
      canvas.className = 'orb-canvas';
      canvas.setAttribute('aria-hidden', 'true');
      orb.insertBefore(canvas, still || null);
      var ctx = canvas.getContext('2d', {willReadFrequently: true});
      if (!ctx || !video.videoWidth || !video.videoHeight) return;

      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      orb.setAttribute('data-mode', 'mp4');
      var pending = false;

      var render = function(){
        if (video.paused || video.ended || video.readyState < 2) return;
        try {
          ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
          var frame = ctx.getImageData(0, 0, canvas.width, canvas.height);
          var px = frame.data;
          for (var i = 0; i < px.length; i += 4) {
            var brightness = Math.max(px[i], px[i + 1], px[i + 2]);
            var darkness = Math.min(px[i], px[i + 1], px[i + 2]);
            var chroma = brightness - darkness;
            var colorAlpha = Math.max(0, Math.min(1, (chroma - 15) / 45));
            var lightAlpha = Math.max(0, Math.min(1, (brightness - 155) / 75));
            var alpha = Math.max(colorAlpha, lightAlpha);
            px[i + 3] = Math.round(px[i + 3] * alpha);
            if (alpha === 0) px[i] = px[i + 1] = px[i + 2] = 0;
          }
          ctx.putImageData(frame, 0, 0);
        } catch (err) {
          finish();
        }
      };
      var schedule = function(){
        if (pending || video.paused || video.ended) return;
        pending = true;
        var callback = function(){ pending = false; render(); schedule(); };
        if (typeof video.requestVideoFrameCallback === 'function') video.requestVideoFrameCallback(callback);
        else window.requestAnimationFrame(callback);
      };
      video.addEventListener('playing', schedule);
      schedule();
    };

    video.addEventListener('playing', function(){
      clearTimeout(guard);
      orb.setAttribute('data-state', 'memutar');
    }, {once: true});
    video.addEventListener('ended', finish, {once: true});
    video.addEventListener('error', finish, {once: true});
    video.addEventListener('loadedmetadata', function(){
      var source = video.currentSrc || '';
      if (/\.mp4(?:$|[?#])/i.test(source) || /^data:video\/mp4/i.test(source)) prepareMp4Canvas();
    }, {once: true});

    guard = window.setTimeout(finish, 15000);
    try {
      var playback = video.play();
      if (playback && typeof playback.catch === 'function') playback.catch(finish);
    } catch (err) {
      finish();
    }
  } else if (orb) {
    orb.setAttribute('data-state', 'selesai');
  }

  var rail = $('#rail');
  if (rail) {
    var step = function(direction){
      var card = $('.nc', rail);
      rail.scrollBy({left: direction * (card ? card.offsetWidth + 22 : 380), behavior: 'smooth'});
    };
    var previous = $('#rPrev'), next = $('#rNext');
    if (previous) previous.addEventListener('click', function(){ step(-1); });
    if (next) next.addEventListener('click', function(){ step(1); });
  }
})();
