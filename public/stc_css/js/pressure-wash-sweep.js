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
  var replayBtn = host.querySelector('.pressure-wash-replay');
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
  var DPR = Math.min(window.devicePixelRatio || 1, 2);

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
  var spraying = false;
  var mist = [];
  var droplets = [];
  var drips = [];
  var fadeOutStarted = false;

  function rand(min, max) {
    return min + Math.random() * (max - min);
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

    // Mottled industrial dust / weathered concrete
    var blotches = Math.floor((width * height) / 900);
    for (var i = 0; i < blotches; i++) {
      var x = Math.random() * width;
      var y = Math.random() * height;
      var r = rand(6, 28);
      var shade = rand(40, 95);
      grimeCtx.fillStyle = 'rgba(' + shade + ',' + (shade - 8) + ',' + (shade - 16) + ',' + rand(0.08, 0.28) + ')';
      grimeCtx.beginPath();
      grimeCtx.ellipse(x, y, r * rand(0.7, 1.4), r, rand(0, Math.PI), 0, Math.PI * 2);
      grimeCtx.fill();
    }

    // Fine grit noise (chunked for speed)
    var step = 4;
    for (var gy = 0; gy < height; gy += step) {
      for (var gx = 0; gx < width; gx += step) {
        if (Math.random() > 0.55) {
          continue;
        }
        var n = rand(50, 120);
        grimeCtx.fillStyle = 'rgba(' + n + ',' + (n - 10) + ',' + (n - 20) + ',' + rand(0.04, 0.14) + ')';
        grimeCtx.fillRect(gx, gy, step, step);
      }
    }

    // Streaky runoff stains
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

  function eraseFan(ix, iy, angle) {
    var reach = Math.max(width, height) * 0.22;
    var half = FAN_RAD / 2;
    grimeCtx.save();
    grimeCtx.globalCompositeOperation = 'destination-out';
    grimeCtx.beginPath();
    grimeCtx.moveTo(ix, iy);
    grimeCtx.arc(ix, iy, reach * 0.08, angle - half, angle + half);
    grimeCtx.closePath();
    // Flat triangular footprint along the impact line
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

    // Soft soft-edge scrub along the stroke
    grimeCtx.lineWidth = 28;
    grimeCtx.lineCap = 'round';
    grimeCtx.strokeStyle = 'rgba(0,0,0,0.55)';
    grimeCtx.beginPath();
    grimeCtx.moveTo(sprayPrevX, sprayPrevY);
    grimeCtx.lineTo(ix, iy);
    grimeCtx.stroke();
    grimeCtx.restore();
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
    // Lance approaches from off-banner, tracking impact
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

    // Stainless lance body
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

    // Highlight stripe
    ctx.strokeStyle = 'rgba(255,255,255,0.55)';
    ctx.lineWidth = 1.5;
    ctx.beginPath();
    ctx.moveTo(buttX + px * 2, buttY + py * 2);
    ctx.lineTo(tipX - ux * 22 + px * 2, tipY - uy * 22 + py * 2);
    ctx.stroke();

    // Brass quick-connect collar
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

    // Green 25° fan-jet nozzle tip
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
    // Soft V cone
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

    // High-velocity streaks inside the fan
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

    // Bright frothy impact line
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
      ctx.fillStyle = 'rgba(226, 242, 255,' + (0.22 * m.life) + ')';
      ctx.beginPath();
      ctx.arc(m.x, m.y, m.r, 0, Math.PI * 2);
      ctx.fill();
    }

    for (var j = droplets.length - 1; j >= 0; j--) {
      var d = droplets[j];
      d.vy += 0.22; // gravity arc
      d.x += d.vx;
      d.y += d.vy;
      d.life -= dt * 1.4;
      if (d.life <= 0 || d.y > height + 20) {
        droplets.splice(j, 1);
        continue;
      }
      ctx.fillStyle = 'rgba(255,255,255,' + (0.75 * d.life) + ')';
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
      ctx.strokeStyle = 'rgba(186, 230, 253,' + (0.45 * dr.life) + ')';
      ctx.lineWidth = 1.4;
      ctx.beginPath();
      ctx.moveTo(dr.x, dr.y);
      ctx.lineTo(dr.x + 0.4, dr.y + dr.len);
      ctx.stroke();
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

    var pos;
    var dir = 1;
    if (!interactive) {
      pos = pathAt(t);
      sprayPrevX = sprayX || pos.x;
      sprayPrevY = sprayY || pos.y;
      sprayX = pos.x;
      sprayY = pos.y;
      dir = pos.dir;
      eraseFan(sprayX, sprayY, dir > 0 ? 0 : Math.PI);
      spawnEffects(sprayX, sprayY, dir > 0 ? -0.35 : Math.PI + 0.35, 1);
    } else if (spraying) {
      eraseFan(sprayX, sprayY, Math.atan2(sprayY - sprayPrevY, sprayX - sprayPrevX) || 0);
      spawnEffects(sprayX, sprayY, Math.atan2(sprayY - (sprayY - 28), sprayX - (sprayX - 36 * (sprayX > width / 2 ? -1 : 1))), 1.1);
      dir = sprayX > width / 2 ? -1 : 1;
    }

    // Draw remaining grime
    ctx.drawImage(grime, 0, 0, width, height);

    if ((!interactive && t < 1) || (interactive && spraying)) {
      var lance = drawLance(sprayX, sprayY, dir);
      drawWaterFan(lance.tipX, lance.tipY, sprayX, sprayY, lance.angle);
    }

    updateParticles(dt);

    if (!interactive && t >= 1) {
      // Finish remaining mist briefly then fade out
      if (!fadeOutStarted) {
        fadeOutStarted = true;
        layer.classList.add('is-fading');
        setTimeout(finishWash, 480);
      }
      if (mist.length || droplets.length || drips.length) {
        rafId = requestAnimationFrame(frame);
      }
      return;
    }

    // Interactive idle: keep a still grime frame, but stop the loop (0% CPU) until the next spray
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

  function finishWash() {
    stopLoop();
    mist = [];
    droplets = [];
    drips = [];
    ctx.clearRect(0, 0, width, height);
    layer.classList.remove('is-fading', 'is-interactive');
    layer.style.display = 'none';
    interactive = false;
    spraying = false;
    if (replayBtn) {
      replayBtn.disabled = false;
      replayBtn.classList.add('is-visible');
    }
  }

  function startAutoWash() {
    stopLoop();
    fadeOutStarted = false;
    interactive = false;
    spraying = false;
    layer.style.display = '';
    layer.classList.remove('is-fading', 'is-interactive');
    layer.style.opacity = '1';
    mist = [];
    droplets = [];
    drips = [];
    buildGrime();
    startTs = 0;
    var first = pathAt(0);
    sprayX = sprayPrevX = first.x;
    sprayY = sprayPrevY = first.y;
    if (replayBtn) {
      replayBtn.classList.remove('is-visible');
      replayBtn.disabled = true;
    }
    running = true;
    rafId = requestAnimationFrame(frame);
  }

  function startInteractiveReplay() {
    stopLoop();
    fadeOutStarted = false;
    interactive = true;
    spraying = false;
    layer.style.display = '';
    layer.style.opacity = '1';
    layer.classList.remove('is-fading');
    layer.classList.add('is-interactive');
    mist = [];
    droplets = [];
    drips = [];
    buildGrime();
    ctx.clearRect(0, 0, width, height);
    ctx.drawImage(grime, 0, 0, width, height);
    if (replayBtn) {
      replayBtn.disabled = false;
      replayBtn.classList.add('is-visible');
    }
    running = true;
    rafId = requestAnimationFrame(frame);
  }

  function pointerPos(e) {
    var rect = canvas.getBoundingClientRect();
    var clientX = e.clientX;
    var clientY = e.clientY;
    if (e.touches && e.touches[0]) {
      clientX = e.touches[0].clientX;
      clientY = e.touches[0].clientY;
    }
    return {
      x: ((clientX - rect.left) / rect.width) * width,
      y: ((clientY - rect.top) / rect.height) * height
    };
  }

  function onPointerDown(e) {
    if (!interactive) {
      return;
    }
    // Do not preventDefault on touchstart/pointerdown so vertical page scroll stays free;
    // once the user starts dragging we track spray without blocking the document scroll chain.
    var p = pointerPos(e);
    sprayPrevX = sprayX = p.x;
    sprayPrevY = sprayY = p.y;
    spraying = true;
    if (e.pointerId != null && layer.setPointerCapture) {
      try {
        layer.setPointerCapture(e.pointerId);
      } catch (err) { /* older WebViews */ }
    }
    // Resume the render loop if it idled after the last spray
    if (!rafId) {
      running = true;
      rafId = requestAnimationFrame(frame);
    }
  }

  function onPointerMove(e) {
    if (!interactive || !spraying) {
      return;
    }
    sprayPrevX = sprayX;
    sprayPrevY = sprayY;
    var p = pointerPos(e);
    sprayX = p.x;
    sprayY = p.y;
  }

  function onPointerUp() {
    spraying = false;
  }

  layer.addEventListener('pointerdown', onPointerDown, { passive: false });
  layer.addEventListener('pointermove', onPointerMove, { passive: false });
  layer.addEventListener('pointerup', onPointerUp);
  layer.addEventListener('pointercancel', onPointerUp);
  layer.addEventListener('pointerleave', onPointerUp);

  if (replayBtn) {
    replayBtn.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      startInteractiveReplay();
    });
  }

  var resizeTimer = 0;
  window.addEventListener('resize', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function () {
      var wasRunning = running;
      var wasInteractive = interactive;
      resize();
      if (!wasRunning && layer.style.display === 'none') {
        return;
      }
      if (wasInteractive) {
        ctx.clearRect(0, 0, width, height);
        ctx.drawImage(grime, 0, 0, width, height);
      }
    }, 120);
  });

  // Boot after layout so hero dimensions are accurate
  function boot() {
    resize();
    startAutoWash();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    // Defer one frame so owl-carousel can settle height
    requestAnimationFrame(boot);
  }
})();
