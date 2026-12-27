/**
 * ShaarCo homepage high-pressure 25° fan-jet wash sweep.
 * Lightweight Canvas 2D — no libraries. Auto-plays once, then idles at 0% CPU.
 */
(function () {
  'use strict';

  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    return;
  }

  var host = document.getElementById('shaarcoPressureWashHero');
  if (!host) {
    return;
  }

  var layer = host.querySelector('.pressure-wash-layer');
  var canvas = host.querySelector('.pressure-wash-canvas');
  var modeBtn = host.querySelector('.pressure-wash-replay');
  if (!layer || !canvas) {
    return;
  }

  var ctx = canvas.getContext('2d');
  if (!ctx) {
    return;
  }

  var FAN_DEG = 25;
  var FAN_RAD = (FAN_DEG * Math.PI) / 180;
  var DURATION_MS = 3700;
  var ERASE_STEP_PX = 9;
  var NOZZLE_SMOOTH = 0.38;
  var DPR = Math.min(window.devicePixelRatio || 1, 2);

  var labelReplay =
    (modeBtn && modeBtn.getAttribute('data-label-replay')) || 'Replay wash';
  var labelExit =
    (modeBtn && modeBtn.getAttribute('data-label-exit')) || 'Exit wash';

  var grime = document.createElement('canvas');
  var grimeCtx = grime.getContext('2d');
  var width = 0;
  var height = 0;
  var rafId = 0;
  var running = false;
  var interactive = false;
  var startTs = 0;
  var sprayX = 0;
  var sprayY = 0;
  var sprayPrevX = 0;
  var sprayPrevY = 0;
  var displayX = 0;
  var displayY = 0;
  var sprayAngle = 0;
  var spraying = false;
  var activePointerId = null;
  var mist = [];
  var droplets = [];
  var drips = [];
  var fadeOutStarted = false;
  var carouselPaused = false;
  var savedCarouselOpts = null;
  var prevHtmlOverflow = '';
  var prevBodyOverflow = '';
  var pageScrollLocked = false;

  function rand(min, max) {
    return min + Math.random() * (max - min);
  }

  function setModeButton(mode) {
    if (!modeBtn) {
      return;
    }
    if (mode === 'exit') {
      modeBtn.textContent = labelExit;
      modeBtn.classList.add('is-exit', 'is-visible');
      modeBtn.setAttribute('aria-label', labelExit);
      modeBtn.disabled = false;
    } else if (mode === 'replay') {
      modeBtn.textContent = labelReplay;
      modeBtn.classList.remove('is-exit');
      modeBtn.classList.add('is-visible');
      modeBtn.setAttribute('aria-label', labelReplay);
      modeBtn.disabled = false;
    } else {
      modeBtn.classList.remove('is-visible', 'is-exit');
      modeBtn.textContent = labelReplay;
      modeBtn.setAttribute('aria-label', labelReplay);
      modeBtn.disabled = true;
    }
  }

  function heroCarousels() {
    if (!window.jQuery) {
      return [];
    }
    return host.querySelectorAll('.hero_carousel.owl-loaded');
  }

  function lockPageScroll() {
    if (pageScrollLocked) {
      return;
    }
    prevHtmlOverflow = document.documentElement.style.overflow;
    prevBodyOverflow = document.body.style.overflow;
    document.documentElement.style.overflow = 'hidden';
    document.body.style.overflow = 'hidden';
    pageScrollLocked = true;
  }

  function unlockPageScroll() {
    if (!pageScrollLocked) {
      return;
    }
    document.documentElement.style.overflow = prevHtmlOverflow || '';
    document.body.style.overflow = prevBodyOverflow || '';
    pageScrollLocked = false;
  }

  function pauseHeroCarousel() {
    if (carouselPaused) {
      return;
    }
    savedCarouselOpts = [];
    if (window.jQuery) {
      var $ = window.jQuery;
      var nodes = heroCarousels();
      for (var i = 0; i < nodes.length; i++) {
        var $el = $(nodes[i]);
        var owl = $el.data('owl.carousel');
        if (!owl) {
          continue;
        }
        savedCarouselOpts.push({
          $el: $el,
          touchDrag: owl.settings.touchDrag,
          mouseDrag: owl.settings.mouseDrag,
          pullDrag: owl.settings.pullDrag,
          autoplay: owl.settings.autoplay
        });
        $el.trigger('stop.owl.autoplay');
        owl.settings.touchDrag = false;
        owl.settings.mouseDrag = false;
        owl.settings.pullDrag = false;
        owl.settings.autoplay = false;
      }
    }
    host.classList.add('is-wash-interactive');
    lockPageScroll();
    carouselPaused = true;
  }

  function resumeHeroCarousel() {
    if (!carouselPaused) {
      unlockPageScroll();
      return;
    }
    host.classList.remove('is-wash-interactive');
    if (savedCarouselOpts && window.jQuery) {
      for (var i = 0; i < savedCarouselOpts.length; i++) {
        var item = savedCarouselOpts[i];
        var owl = item.$el.data('owl.carousel');
        if (!owl) {
          continue;
        }
        owl.settings.touchDrag = item.touchDrag;
        owl.settings.mouseDrag = item.mouseDrag;
        owl.settings.pullDrag = item.pullDrag;
        owl.settings.autoplay = item.autoplay;
        if (item.autoplay) {
          item.$el.trigger('play.owl.autoplay', [owl.settings.autoplayTimeout || 5000]);
        }
      }
    }
    savedCarouselOpts = null;
    carouselPaused = false;
    unlockPageScroll();
  }

  function resize() {
    var rect = host.getBoundingClientRect();
    width = Math.max(1, Math.floor(rect.width));
    height = Math.max(1, Math.floor(rect.height));
    canvas.width = Math.floor(width * DPR);
    canvas.height = Math.floor(height * DPR);
    canvas.style.width = width + 'px';
    canvas.style.height = height + 'px';
    ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
    buildGrime();
  }

  function buildGrime() {
    grime.width = Math.floor(width * DPR);
    grime.height = Math.floor(height * DPR);
    grimeCtx.setTransform(DPR, 0, 0, DPR, 0, 0);
    grimeCtx.clearRect(0, 0, width, height);

    var g = grimeCtx.createLinearGradient(0, 0, width, height);
    g.addColorStop(0, 'rgba(92, 78, 62, 0.82)');
    g.addColorStop(0.35, 'rgba(74, 68, 58, 0.88)');
    g.addColorStop(0.7, 'rgba(110, 98, 82, 0.84)');
    g.addColorStop(1, 'rgba(68, 62, 54, 0.9)');
    grimeCtx.fillStyle = g;
    grimeCtx.fillRect(0, 0, width, height);

    var blotches = Math.floor((width * height) / 900);
    for (var i = 0; i < blotches; i++) {
      var x = Math.random() * width;
      var y = Math.random() * height;
      var r = rand(6, 28);
      var shade = rand(40, 95);
      grimeCtx.fillStyle =
        'rgba(' + shade + ',' + (shade - 8) + ',' + (shade - 16) + ',' + rand(0.08, 0.28) + ')';
      grimeCtx.beginPath();
      grimeCtx.ellipse(x, y, r * rand(0.7, 1.4), r, rand(0, Math.PI), 0, Math.PI * 2);
      grimeCtx.fill();
    }

    var step = 4;
    for (var gy = 0; gy < height; gy += step) {
      for (var gx = 0; gx < width; gx += step) {
        if (Math.random() > 0.55) {
          continue;
        }
        var n = rand(50, 120);
        grimeCtx.fillStyle =
          'rgba(' + n + ',' + (n - 10) + ',' + (n - 20) + ',' + rand(0.04, 0.14) + ')';
        grimeCtx.fillRect(gx, gy, step, step);
      }
    }

    for (var s = 0; s < 18; s++) {
      var sx = rand(0, width);
      grimeCtx.strokeStyle = 'rgba(55, 48, 40, ' + rand(0.12, 0.28) + ')';
      grimeCtx.lineWidth = rand(1, 3);
      grimeCtx.beginPath();
      grimeCtx.moveTo(sx, rand(0, height * 0.2));
      grimeCtx.bezierCurveTo(
        sx + rand(-20, 20),
        height * 0.4,
        sx + rand(-30, 30),
        height * 0.7,
        sx + rand(-15, 15),
        height
      );
      grimeCtx.stroke();
    }
  }

  /**
   * Scripted zig-zag path: top L→R, mid R→L, bottom L→R (~3.5–4s).
   */
  function pathAt(t) {
    var p = Math.min(1, Math.max(0, t));
    var marginX = width * 0.04;
    var left = marginX;
    var right = width - marginX;
    var yTop = height * 0.18;
    var yMid = height * 0.5;
    var yBot = height * 0.82;
    var wobble = Math.sin(p * Math.PI * 10) * (height * 0.018);

    var seg = p * 3;
    var local;
    var x;
    var y;
    var dir;

    if (seg < 1) {
      local = seg;
      x = left + (right - left) * local;
      y = yTop + wobble + Math.sin(local * Math.PI) * (height * 0.02);
      dir = 1;
    } else if (seg < 2) {
      local = seg - 1;
      x = right - (right - left) * local;
      y = yMid + wobble - Math.sin(local * Math.PI) * (height * 0.025);
      dir = -1;
    } else {
      local = seg - 2;
      x = left + (right - left) * local;
      y = yBot + wobble + Math.sin(local * Math.PI) * (height * 0.02);
      dir = 1;
    }

    return { x: x, y: y, dir: dir };
  }

  function eraseFanImpact(ix, iy, angle) {
    var reach = Math.max(width, height) * 0.22;
    var half = FAN_RAD / 2;
    grimeCtx.save();
    grimeCtx.globalCompositeOperation = 'destination-out';

    var tipReach = reach * 0.55;
    var ax = ix + Math.cos(angle - half) * tipReach;
    var ay = iy + Math.sin(angle - half) * tipReach;
    var bx = ix + Math.cos(angle + half) * tipReach;
    var by = iy + Math.sin(angle + half) * tipReach;
    grimeCtx.beginPath();
    grimeCtx.moveTo(ix - Math.cos(angle) * 8, iy - Math.sin(angle) * 8);
    grimeCtx.lineTo(ax, ay);
    grimeCtx.lineTo(bx, by);
    grimeCtx.closePath();
    grimeCtx.fillStyle = 'rgba(0,0,0,0.92)';
    grimeCtx.fill();

    // Soft round scrub so interpolated stamps blend into a continuous stripe
    grimeCtx.beginPath();
    grimeCtx.arc(ix, iy, 16, 0, Math.PI * 2);
    grimeCtx.fillStyle = 'rgba(0,0,0,0.72)';
    grimeCtx.fill();

    grimeCtx.restore();
  }

  /**
   * Stamp erase footprints every ~8–10px along prev→curr so fast swipes leave no gaps.
   */
  function eraseFanSegment(x0, y0, x1, y1) {
    var dx = x1 - x0;
    var dy = y1 - y0;
    var dist = Math.hypot(dx, dy);
    var angle = dist > 0.001 ? Math.atan2(dy, dx) : sprayAngle || 0;
    sprayAngle = angle;

    if (dist < 0.5) {
      eraseFanImpact(x1, y1, angle);
      return angle;
    }

    var steps = Math.max(1, Math.ceil(dist / ERASE_STEP_PX));
    for (var i = 1; i <= steps; i++) {
      var t = i / steps;
      eraseFanImpact(x0 + dx * t, y0 + dy * t, angle);
    }
    return angle;
  }

  function spawnEffects(ix, iy, angle, intensity) {
    var n = Math.floor(4 * intensity);
    for (var i = 0; i < n; i++) {
      mist.push({
        x: ix + rand(-18, 18),
        y: iy + rand(-10, 10),
        r: rand(8, 22),
        life: 1,
        vx: Math.cos(angle + rand(-0.6, 0.6)) * rand(0.4, 1.6),
        vy: Math.sin(angle + rand(-0.6, 0.6)) * rand(0.2, 1.2) - rand(0.2, 0.8)
      });
    }
    for (var d = 0; d < Math.floor(5 * intensity); d++) {
      var a = angle + rand(-FAN_RAD, FAN_RAD);
      var speed = rand(2.5, 7);
      droplets.push({
        x: ix,
        y: iy,
        vx: Math.cos(a) * speed + rand(-0.5, 0.5),
        vy: Math.sin(a) * speed * 0.35 - rand(1.5, 4),
        life: 1,
        r: rand(1.2, 2.8)
      });
    }
    if (Math.random() < 0.35 * intensity) {
      drips.push({
        x: ix + rand(-12, 12),
        y: iy + 4,
        len: rand(8, 28),
        life: 1,
        speed: rand(0.6, 1.4)
      });
    }
  }

  function drawLance(ix, iy, dir) {
    var fromRight = dir < 0;
    var tipX = ix + (fromRight ? 36 : -36);
    var tipY = iy - 28;
    var buttX = fromRight ? width + 40 : -40;
    var buttY = iy - height * 0.18;

    var dx = tipX - buttX;
    var dy = tipY - buttY;
    var len = Math.sqrt(dx * dx + dy * dy) || 1;
    var ux = dx / len;
    var uy = dy / len;
    var px = -uy;
    var py = ux;

    ctx.save();

    var grad = ctx.createLinearGradient(buttX, buttY, tipX, tipY);
    grad.addColorStop(0, '#9aa3ad');
    grad.addColorStop(0.45, '#e8edf2');
    grad.addColorStop(1, '#7d8792');
    ctx.strokeStyle = grad;
    ctx.lineWidth = 7;
    ctx.lineCap = 'round';
    ctx.beginPath();
    ctx.moveTo(buttX, buttY);
    ctx.lineTo(tipX - ux * 18, tipY - uy * 18);
    ctx.stroke();

    ctx.strokeStyle = 'rgba(255,255,255,0.55)';
    ctx.lineWidth = 1.5;
    ctx.beginPath();
    ctx.moveTo(buttX + px * 2, buttY + py * 2);
    ctx.lineTo(tipX - ux * 22 + px * 2, tipY - uy * 22 + py * 2);
    ctx.stroke();

    var cx = tipX - ux * 22;
    var cy = tipY - uy * 22;
    ctx.fillStyle = '#c6923c';
    ctx.beginPath();
    ctx.ellipse(cx, cy, 9, 6, Math.atan2(uy, ux), 0, Math.PI * 2);
    ctx.fill();
    ctx.fillStyle = '#e0b45a';
    ctx.beginPath();
    ctx.ellipse(cx - ux * 2, cy - uy * 2, 7, 4.5, Math.atan2(uy, ux), 0, Math.PI * 2);
    ctx.fill();

    ctx.fillStyle = '#2f9e44';
    ctx.beginPath();
    ctx.moveTo(tipX - ux * 14 + px * 5, tipY - uy * 14 + py * 5);
    ctx.lineTo(tipX - ux * 14 - px * 5, tipY - uy * 14 - py * 5);
    ctx.lineTo(tipX + ux * 2, tipY + uy * 2);
    ctx.closePath();
    ctx.fill();
    ctx.fillStyle = '#40c057';
    ctx.beginPath();
    ctx.arc(tipX - ux * 6, tipY - uy * 6, 3.2, 0, Math.PI * 2);
    ctx.fill();

    ctx.restore();

    return { tipX: tipX, tipY: tipY, angle: Math.atan2(iy - tipY, ix - tipX) };
  }

  function drawWaterFan(tipX, tipY, ix, iy, angle) {
    var half = FAN_RAD / 2;
    var dist = Math.hypot(ix - tipX, iy - tipY);
    var reach = Math.max(dist, 40);

    ctx.save();
    var fan = ctx.createLinearGradient(tipX, tipY, ix, iy);
    fan.addColorStop(0, 'rgba(220, 245, 255, 0.15)');
    fan.addColorStop(0.45, 'rgba(186, 230, 253, 0.35)');
    fan.addColorStop(1, 'rgba(255, 255, 255, 0.55)');
    ctx.fillStyle = fan;
    ctx.beginPath();
    ctx.moveTo(tipX, tipY);
    ctx.lineTo(
      tipX + Math.cos(angle - half) * reach,
      tipY + Math.sin(angle - half) * reach
    );
    ctx.lineTo(
      tipX + Math.cos(angle + half) * reach,
      tipY + Math.sin(angle + half) * reach
    );
    ctx.closePath();
    ctx.fill();

    for (var i = 0; i < 10; i++) {
      var a = angle + rand(-half, half);
      var start = rand(0.15, 0.45) * reach;
      var end = rand(0.7, 0.98) * reach;
      ctx.strokeStyle = 'rgba(255,255,255,' + rand(0.35, 0.85) + ')';
      ctx.lineWidth = rand(0.6, 1.6);
      ctx.beginPath();
      ctx.moveTo(tipX + Math.cos(a) * start, tipY + Math.sin(a) * start);
      ctx.lineTo(tipX + Math.cos(a) * end, tipY + Math.sin(a) * end);
      ctx.stroke();
    }

    ctx.strokeStyle = 'rgba(255,255,255,0.9)';
    ctx.lineWidth = 3;
    ctx.lineCap = 'round';
    ctx.beginPath();
    ctx.moveTo(
      tipX + Math.cos(angle - half) * reach * 0.92,
      tipY + Math.sin(angle - half) * reach * 0.92
    );
    ctx.lineTo(
      tipX + Math.cos(angle + half) * reach * 0.92,
      tipY + Math.sin(angle + half) * reach * 0.92
    );
    ctx.stroke();
    ctx.strokeStyle = 'rgba(125, 211, 252, 0.7)';
    ctx.lineWidth = 7;
    ctx.globalAlpha = 0.45;
    ctx.stroke();
    ctx.restore();
  }

  function updateParticles(dt) {
    for (var i = mist.length - 1; i >= 0; i--) {
      var m = mist[i];
      m.x += m.vx;
      m.y += m.vy;
      m.r += 0.35;
      m.life -= dt * 1.8;
      if (m.life <= 0) {
        mist.splice(i, 1);
        continue;
      }
      ctx.fillStyle = 'rgba(226, 242, 255,' + 0.22 * m.life + ')';
      ctx.beginPath();
      ctx.arc(m.x, m.y, m.r, 0, Math.PI * 2);
      ctx.fill();
    }

    for (var j = droplets.length - 1; j >= 0; j--) {
      var d = droplets[j];
      d.vy += 0.22;
      d.x += d.vx;
      d.y += d.vy;
      d.life -= dt * 1.4;
      if (d.life <= 0 || d.y > height + 20) {
        droplets.splice(j, 1);
        continue;
      }
      ctx.fillStyle = 'rgba(255,255,255,' + 0.75 * d.life + ')';
      ctx.beginPath();
      ctx.arc(d.x, d.y, d.r, 0, Math.PI * 2);
      ctx.fill();
    }

    for (var k = drips.length - 1; k >= 0; k--) {
      var dr = drips[k];
      dr.y += dr.speed;
      dr.len += dr.speed * 0.35;
      dr.life -= dt * 0.55;
      if (dr.life <= 0 || dr.y > height) {
        drips.splice(k, 1);
        continue;
      }
      ctx.strokeStyle = 'rgba(186, 230, 253,' + 0.45 * dr.life + ')';
      ctx.lineWidth = 1.4;
      ctx.beginPath();
      ctx.moveTo(dr.x, dr.y);
      ctx.lineTo(dr.x + 0.4, dr.y + dr.len);
      ctx.stroke();
    }
  }

  function ensureLoop() {
    if (!rafId) {
      running = true;
      rafId = requestAnimationFrame(frame);
    }
  }

  function frame(ts) {
    if (!running) {
      return;
    }
    if (!startTs) {
      startTs = ts;
    }
    var elapsed = ts - startTs;
    var t = interactive ? 1 : elapsed / DURATION_MS;
    var dt = 1 / 60;

    ctx.clearRect(0, 0, width, height);

    var dir = 1;
    if (!interactive) {
      var pos = pathAt(t);
      sprayPrevX = sprayX || pos.x;
      sprayPrevY = sprayY || pos.y;
      eraseFanSegment(sprayPrevX, sprayPrevY, pos.x, pos.y);
      sprayX = displayX = pos.x;
      sprayY = displayY = pos.y;
      dir = pos.dir;
      spawnEffects(sprayX, sprayY, dir > 0 ? -0.35 : Math.PI + 0.35, 1);
    } else if (spraying) {
      // Smooth nozzle toward the latest finger position (buttery, no jumps)
      displayX += (sprayX - displayX) * NOZZLE_SMOOTH;
      displayY += (sprayY - displayY) * NOZZLE_SMOOTH;
      dir = sprayX > width / 2 ? -1 : 1;
      spawnEffects(displayX, displayY, sprayAngle || (dir > 0 ? -0.35 : Math.PI + 0.35), 0.85);
    } else {
      displayX += (sprayX - displayX) * NOZZLE_SMOOTH;
      displayY += (sprayY - displayY) * NOZZLE_SMOOTH;
    }

    ctx.drawImage(grime, 0, 0, width, height);

    if ((!interactive && t < 1) || (interactive && spraying)) {
      var lance = drawLance(displayX, displayY, dir);
      drawWaterFan(lance.tipX, lance.tipY, displayX, displayY, lance.angle);
    }

    updateParticles(dt);

    if (!interactive && t >= 1) {
      if (!fadeOutStarted) {
        fadeOutStarted = true;
        layer.classList.add('is-fading');
        setTimeout(finishWash, 480);
      }
      if (mist.length || droplets.length || drips.length) {
        rafId = requestAnimationFrame(frame);
      } else {
        rafId = 0;
      }
      return;
    }

    if (interactive && !spraying && !mist.length && !droplets.length && !drips.length) {
      rafId = 0;
      return;
    }

    rafId = requestAnimationFrame(frame);
  }

  function stopLoop() {
    running = false;
    if (rafId) {
      cancelAnimationFrame(rafId);
      rafId = 0;
    }
  }

  function releasePointerCaptureSafe() {
    if (activePointerId != null && layer.releasePointerCapture) {
      try {
        layer.releasePointerCapture(activePointerId);
      } catch (err) {
        /* ignore */
      }
    }
    activePointerId = null;
  }

  function finishWash() {
    stopLoop();
    mist = [];
    droplets = [];
    drips = [];
    spraying = false;
    interactive = false;
    releasePointerCaptureSafe();
    resumeHeroCarousel();
    ctx.clearRect(0, 0, width, height);
    layer.classList.remove('is-fading', 'is-interactive');
    layer.style.display = 'none';
    layer.style.opacity = '1';
    setModeButton('replay');
  }

  function exitWash() {
    // Immediate clean exit from interactive mode
    stopLoop();
    mist = [];
    droplets = [];
    drips = [];
    spraying = false;
    interactive = false;
    fadeOutStarted = false;
    releasePointerCaptureSafe();
    resumeHeroCarousel();
    layer.classList.add('is-fading');
    setTimeout(function () {
      ctx.clearRect(0, 0, width, height);
      layer.classList.remove('is-fading', 'is-interactive');
      layer.style.display = 'none';
      layer.style.opacity = '1';
      setModeButton('replay');
    }, 280);
  }

  function startAutoWash() {
    stopLoop();
    fadeOutStarted = false;
    interactive = false;
    spraying = false;
    releasePointerCaptureSafe();
    resumeHeroCarousel();
    layer.style.display = '';
    layer.classList.remove('is-fading', 'is-interactive');
    layer.style.opacity = '1';
    mist = [];
    droplets = [];
    drips = [];
    buildGrime();
    startTs = 0;
    var first = pathAt(0);
    sprayX = sprayPrevX = displayX = first.x;
    sprayY = sprayPrevY = displayY = first.y;
    setModeButton('hidden');
    running = true;
    rafId = requestAnimationFrame(frame);
  }

  function startInteractiveReplay() {
    stopLoop();
    fadeOutStarted = false;
    interactive = true;
    spraying = false;
    releasePointerCaptureSafe();
    layer.style.display = '';
    layer.style.opacity = '1';
    layer.classList.remove('is-fading');
    layer.classList.add('is-interactive');
    mist = [];
    droplets = [];
    drips = [];
    buildGrime();
    sprayX = sprayPrevX = displayX = width * 0.5;
    sprayY = sprayPrevY = displayY = height * 0.5;
    ctx.clearRect(0, 0, width, height);
    ctx.drawImage(grime, 0, 0, width, height);
    pauseHeroCarousel();
    setModeButton('exit');
    running = true;
    rafId = requestAnimationFrame(frame);
  }

  function clientPoint(e) {
    var clientX;
    var clientY;
    if (e.touches && e.touches.length) {
      clientX = e.touches[0].clientX;
      clientY = e.touches[0].clientY;
    } else if (e.changedTouches && e.changedTouches.length) {
      clientX = e.changedTouches[0].clientX;
      clientY = e.changedTouches[0].clientY;
    } else {
      clientX = e.clientX;
      clientY = e.clientY;
    }
    return { clientX: clientX, clientY: clientY };
  }

  function pointerPos(e) {
    var rect = canvas.getBoundingClientRect();
    var pt = clientPoint(e);
    return {
      x: ((pt.clientX - rect.left) / rect.width) * width,
      y: ((pt.clientY - rect.top) / rect.height) * height
    };
  }

  function isPrimaryPointer(e) {
    if (e.pointerId == null) {
      return true;
    }
    if (activePointerId == null) {
      return true;
    }
    return e.pointerId === activePointerId;
  }

  function beginSpray(e) {
    if (!interactive) {
      return;
    }
    // Ignore secondary fingers while one spray is already active
    if (activePointerId != null && e.pointerId != null && e.pointerId !== activePointerId) {
      return;
    }

    if (typeof e.preventDefault === 'function') {
      e.preventDefault();
    }
    if (typeof e.stopPropagation === 'function') {
      e.stopPropagation();
    }

    var p = pointerPos(e);
    sprayPrevX = sprayX = displayX = p.x;
    sprayPrevY = sprayY = displayY = p.y;
    spraying = true;
    activePointerId = e.pointerId != null ? e.pointerId : 'touch';

    if (e.pointerId != null && layer.setPointerCapture) {
      try {
        layer.setPointerCapture(e.pointerId);
      } catch (err) {
        /* older WebViews */
      }
    }

    eraseFanImpact(p.x, p.y, sprayAngle || 0);
    ensureLoop();
  }

  function moveSpray(e) {
    if (!interactive || !spraying || !isPrimaryPointer(e)) {
      return;
    }
    if (typeof e.preventDefault === 'function') {
      e.preventDefault();
    }
    if (typeof e.stopPropagation === 'function') {
      e.stopPropagation();
    }

    var p = pointerPos(e);
    // Always interpolate from the last accepted point → current, so fast swipes stay continuous
    eraseFanSegment(sprayX, sprayY, p.x, p.y);
    sprayPrevX = sprayX;
    sprayPrevY = sprayY;
    sprayX = p.x;
    sprayY = p.y;
    ensureLoop();
  }

  function endSpray(e) {
    if (!interactive) {
      return;
    }
    if (e && e.pointerId != null && activePointerId != null && e.pointerId !== activePointerId) {
      return;
    }
    if (e && typeof e.stopPropagation === 'function') {
      e.stopPropagation();
    }
    spraying = false;
    releasePointerCaptureSafe();
  }

  function onPointerDown(e) {
    if (e.pointerType === 'mouse' && e.button !== 0) {
      return;
    }
    beginSpray(e);
  }

  function onPointerMove(e) {
    moveSpray(e);
  }

  function onPointerUp(e) {
    endSpray(e);
  }

  function onTouchStart(e) {
    beginSpray(e);
  }

  function onTouchMove(e) {
    moveSpray(e);
  }

  function onTouchEnd(e) {
    endSpray(e);
  }

  // Prefer Pointer Events when available (covers mouse + modern Android WebView).
  // Fall back to Touch Events only when PointerEvent is missing, so we never double-fire.
  // Always use { passive: false } so preventDefault can block scroll / pull-to-refresh / carousel swipe.
  // Do NOT listen to pointerleave — edge wobble used to drop the drag.
  if (window.PointerEvent) {
    layer.addEventListener('pointerdown', onPointerDown, { passive: false });
    layer.addEventListener('pointermove', onPointerMove, { passive: false });
    layer.addEventListener('pointerup', onPointerUp, { passive: false });
    layer.addEventListener('pointercancel', onPointerUp, { passive: false });
  } else {
    layer.addEventListener('touchstart', onTouchStart, { passive: false });
    layer.addEventListener('touchmove', onTouchMove, { passive: false });
    layer.addEventListener('touchend', onTouchEnd, { passive: false });
    layer.addEventListener('touchcancel', onTouchEnd, { passive: false });
  }

  if (modeBtn) {
    modeBtn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      if (interactive) {
        exitWash();
      } else {
        startInteractiveReplay();
      }
    });
  }

  var resizeTimer = 0;
  window.addEventListener('resize', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function () {
      var wasInteractive = interactive;
      var layerHidden = layer.style.display === 'none';
      resize();
      if (layerHidden && !wasInteractive) {
        return;
      }
      if (wasInteractive) {
        ctx.clearRect(0, 0, width, height);
        ctx.drawImage(grime, 0, 0, width, height);
      }
    }, 120);
  });

  function boot() {
    resize();
    startAutoWash();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    requestAnimationFrame(boot);
  }
})();
