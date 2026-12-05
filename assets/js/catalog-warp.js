/* ===== CATALOG: warp gambar saat scroll (WebGL) + efek teks + glow kursor =====
   Smooth scroll tetap punya app.js. File ini cuma MEMBACA scrollY, tidak
   menggeser konten sendiri, jadi tidak ada smooth scroll dobel.
   Aktif hanya kalau <body> punya class "gl-page", mouse (pointer:fine),
   dan user tidak memilih reduced-motion. Selain itu halaman tampil normal. */
(function () {
  'use strict';

  var body = document.body;
  if (!body.classList.contains('gl-page')) return;
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  if (!matchMedia('(pointer: fine)').matches) return;

  var grid = document.getElementById('cg');
  if (!grid) return;
  var cards = [].slice.call(grid.querySelectorAll('a.card'));
  if (!cards.length) return;

  var MAXW = 1200;                       // lebar maksimum texture (px)
  var CH = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ()/<>*+abcdefghijklmnopqrstuvwxyz';

  /* ---------- teks: judul dipecah per huruf, label bisa di-scramble ---------- */
  function visuallyHidden(text) {
    var s = document.createElement('span');
    s.className = 'vh';
    s.textContent = text;
    return s;
  }

  function splitTitle(h3, it) {
    var node = null;
    for (var n = h3.firstChild; n; n = n.nextSibling) {
      if (n.nodeType === 3 && n.textContent.trim()) { node = n; break; }
    }
    if (!node) return;
    var text = node.textContent.trim();
    var tn = document.createElement('span');
    tn.className = 'tn';
    tn.setAttribute('aria-hidden', 'true');
    var words = text.split(' ');
    words.forEach(function (word, wi) {
      var w = document.createElement('span');
      w.className = 'tw';
      Array.from(word).forEach(function (c) {
        var s = document.createElement('span');
        s.className = 'tc';
        s.textContent = c;
        w.appendChild(s);
        it.chars.push(s);
      });
      tn.appendChild(w);
      if (wi < words.length - 1) tn.appendChild(document.createTextNode(' '));
    });
    h3.insertBefore(visuallyHidden(text), node);   // teks asli tetap kebaca screen reader
    h3.insertBefore(tn, node);
    h3.removeChild(node);
    it.tn = tn;
  }

  function prepMeta(el, it) {
    var t = el.textContent.trim();
    if (!t) return;
    var mt = document.createElement('span');
    mt.className = 'mt';
    mt.setAttribute('aria-hidden', 'true');
    mt.textContent = t;
    el.textContent = '';
    el.appendChild(visuallyHidden(t));
    el.appendChild(mt);
    it.meta = el; it.mt = mt; it.orig = t;
  }

  function scramble(it) {
    if (it.busy) return;
    it.busy = true;
    var t = it.orig, n = t.length, f = 0, T = 18;
    (function step() {
      var o = '';
      for (var i = 0; i < n; i++) {
        o += (t[i] === ' ' || i < f / T * n) ? t[i] : CH[Math.random() * CH.length | 0];
      }
      it.mt.textContent = o;
      if (++f <= T) requestAnimationFrame(step);
      else { it.mt.textContent = t; it.busy = false; }
    })();
  }

  var items = cards.map(function (card) {
    var art = card.querySelector('.art');
    var it = {
      art: art, img: art && art.querySelector('img'),
      tex: null, tw: 1, th: 1, failed: false,
      chars: [], tn: null, meta: null, mt: null, orig: '', busy: false,
      radius: 24, bg: '#E9EEF0'
    };
    var h3 = card.querySelector('h3');
    var meta = card.querySelector('.meta');
    if (h3) splitTitle(h3, it);
    if (meta) prepMeta(meta, it);
    return it;
  });

  /* ---------- glow yang ngikutin kursor ---------- */
  var glow = document.createElement('div');
  glow.className = 'glow';
  body.appendChild(glow);

  /* ---------- WebGL: tiap gambar = mesh yang di-bend di vertex shader ---------- */
  var cv = document.createElement('canvas');
  cv.id = 'gl';
  cv.setAttribute('aria-hidden', 'true');
  body.insertBefore(cv, body.firstChild);

  var gl = cv.getContext('webgl', { alpha: true, premultipliedAlpha: true, antialias: true });
  var U = null, INDEX_COUNT = 0;

  function compile(type, src) {
    var s = gl.createShader(type);
    gl.shaderSource(s, src);
    gl.compileShader(s);
    return gl.getShaderParameter(s, gl.COMPILE_STATUS) ? s : null;
  }

  if (gl) {
    var vsSrc =
      'attribute vec2 a;uniform vec4 r;uniform vec2 res;uniform float k;varying vec2 v;' +
      'void main(){v=a;vec2 p=r.xy+a*r.zw;float cx=r.x+r.z*.5;' +
      /* trapesium: lebar atas/bawah beda tergantung arah scroll */
      'p.x=cx+(p.x-cx)*(1.+k*(a.y-.5)*.22);' +
      /* sisi membusur (bulge) */
      'p.x+=k*sin(a.y*3.14159)*(a.x-.5)*r.z*.09;' +
      /* sudut ikut geser vertikal, makin jauh dari tengah layar makin kuat */
      'p.y+=k*(a.x-.5)*r.z*.06*(1.+(p.y/res.y-.5)*2.);' +
      'gl_Position=vec4(p.x/res.x*2.-1.,1.-p.y/res.y*2.,0.,1.);}';
    var fsSrc =
      '#ifdef GL_FRAGMENT_PRECISION_HIGH\nprecision highp float;\n#else\nprecision mediump float;\n#endif\n' +
      'varying vec2 v;uniform sampler2D t;uniform vec2 sz;uniform vec2 crop;uniform float rd;' +
      'void main(){vec2 q=(v-.5)*sz;vec2 d=abs(q)-sz*.5+rd;' +
      'float s=length(max(d,0.))+min(max(d.x,d.y),0.)-rd;' +
      'float al=1.-smoothstep(-1.,.5,s);' +
      /* object-fit: cover, dipotong dari tengah */
      'vec2 uv=(v-.5)*crop+.5;' +
      'gl_FragColor=vec4(texture2D(t,uv).rgb*al,al);}';

    var vs = compile(gl.VERTEX_SHADER, vsSrc);
    var fs = compile(gl.FRAGMENT_SHADER, fsSrc);
    var pr = gl.createProgram();
    if (vs && fs) {
      gl.attachShader(pr, vs); gl.attachShader(pr, fs); gl.linkProgram(pr);
    }
    if (!vs || !fs || !gl.getProgramParameter(pr, gl.LINK_STATUS)) {
      gl = null;
    } else {
      gl.useProgram(pr);
      var N = 24, uv = [], ix = [], i, j;
      for (j = 0; j <= N; j++) for (i = 0; i <= N; i++) uv.push(i / N, j / N);
      for (j = 0; j < N; j++) for (i = 0; i < N; i++) {
        var q = j * (N + 1) + i;
        ix.push(q, q + 1, q + N + 1, q + 1, q + N + 2, q + N + 1);
      }
      var vb = gl.createBuffer();
      gl.bindBuffer(gl.ARRAY_BUFFER, vb);
      gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(uv), gl.STATIC_DRAW);
      var ib = gl.createBuffer();
      gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, ib);
      gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(ix), gl.STATIC_DRAW);
      var loc = gl.getAttribLocation(pr, 'a');
      gl.enableVertexAttribArray(loc);
      gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
      U = {
        r: gl.getUniformLocation(pr, 'r'), res: gl.getUniformLocation(pr, 'res'),
        k: gl.getUniformLocation(pr, 'k'), sz: gl.getUniformLocation(pr, 'sz'),
        crop: gl.getUniformLocation(pr, 'crop'), rd: gl.getUniformLocation(pr, 'rd')
      };
      INDEX_COUNT = ix.length;
      gl.enable(gl.BLEND);
      gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
    }
  }
  if (!gl) cv.parentNode.removeChild(cv);

  function texFrom(c) {
    var t = gl.createTexture();
    try {
      gl.bindTexture(gl.TEXTURE_2D, t);
      gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, c);   // error CORS muncul di sini
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
      gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
    } catch (e) {
      gl.deleteTexture(t);
      throw e;
    }
    return t;
  }

  function readStyle(it) {
    var cs = getComputedStyle(it.art);
    it.bg = cs.backgroundColor || it.bg;
    it.radius = parseFloat(cs.borderTopLeftRadius) || 0;
  }

  /* card tanpa gambar (atau gambarnya gagal dimuat): kotak warna latar .art
     ikut di-warp. Nama produk tetap teks DOM di atasnya. */
  function makeSolid(it) {
    if (!gl || it.tex || it.failed) return;
    readStyle(it);
    try {
      var c = document.createElement('canvas');
      c.width = c.height = 4;
      var x = c.getContext('2d');
      x.fillStyle = it.bg; x.fillRect(0, 0, 4, 4);
      it.tex = texFrom(c); it.tw = 4; it.th = 4;
    } catch (e) { it.failed = true; return; }
    it.art.classList.add('gl-on');
    kick();
  }

  /* gambar -> texture. Di-downscale lewat canvas 2D (kualitas lebih bagus dari
     LINEAR tanpa mipmap) dan dialasi warna latar .art biar PNG transparan aman. */
  function makeTexture(it, im) {
    if (!gl || it.tex || it.failed || !im || !im.complete || !im.naturalWidth) return false;
    readStyle(it);
    var s = Math.min(1, MAXW / im.naturalWidth);
    var w = Math.max(1, Math.round(im.naturalWidth * s));
    var h = Math.max(1, Math.round(im.naturalHeight * s));
    var t = null;
    try {
      var c = document.createElement('canvas');
      c.width = w; c.height = h;
      var x = c.getContext('2d');
      x.fillStyle = it.bg; x.fillRect(0, 0, w, h);
      x.imageSmoothingQuality = 'high';
      x.drawImage(im, 0, 0, w, h);
      t = texFrom(c);
    } catch (e) {
      if (e && e.name === 'SecurityError' && !it.cors) {
        retryWithCors(it);              // gambar dari domain lain: coba minta izin CORS
      } else {
        it.failed = true;               // gambar ini tetap tampil sebagai <img> biasa
        warnCors(it);
      }
      return false;
    }
    it.tex = t; it.tw = w; it.th = h;
    return true;
  }

  function attach(it, im) {
    if (makeTexture(it, im)) {
      it.art.classList.add('gl-on');    // sembunyikan <img> asli, canvas yang gambar
      kick();
    }
  }
  function onImage(it) { attach(it, it.img); }

  function warnCors(it) {
    if (window.console) console.warn('[catalog-warp] Gambar tidak bisa di-warp (diblokir CORS): ' +
      (it.img.currentSrc || it.img.src) + ' . Simpan gambar di server sendiri (mis. assets/img/) lalu isi kolom image dengan path-nya.');
  }

  /* <img> asli tetap tampil selama ini. Kalau server gambar mengizinkan CORS,
     salinan crossorigin dipakai buat texture. Kalau tidak, tetap <img> biasa. */
  function retryWithCors(it) {
    it.cors = true;
    var im2 = new Image();
    im2.crossOrigin = 'anonymous';
    im2.onload = function () { attach(it, im2); };
    im2.onerror = function () { it.failed = true; warnCors(it); };
    im2.src = it.img.currentSrc || it.img.src;
  }

  items.forEach(function (it) {
    if (!gl || !it.art) return;
    if (!it.img) { makeSolid(it); return; }               // belum ada gambar di database
    if (it.img.complete) {
      if (it.img.naturalWidth) onImage(it); else makeSolid(it);   // gambar rusak
    } else {
      it.img.addEventListener('load', function () { onImage(it); });
      it.img.addEventListener('error', function () { makeSolid(it); });
    }
  });

  if (gl) {
    cv.addEventListener('webglcontextlost', function (e) {
      e.preventDefault();               // balik ke <img> biasa
      gl = null;
      items.forEach(function (it) { it.tex = null; if (it.art) it.art.classList.remove('gl-on'); });
      cv.style.display = 'none';
    });
  }

  function draw(k) {
    if (!gl) return;
    gl.clearColor(0, 0, 0, 0);
    gl.clear(gl.COLOR_BUFFER_BIT);
    gl.uniform2f(U.res, innerWidth, innerHeight);
    gl.uniform1f(U.k, k);
    var H = innerHeight;
    items.forEach(function (it) {
      if (!it.tex) return;
      var r = it.art.getBoundingClientRect();
      if (!r.width || !r.height || r.bottom < -80 || r.top > H + 80) return;
      var ea = r.width / r.height, ia = it.tw / it.th, sx = 1, sy = 1;
      if (ia > ea) sx = ea / ia; else sy = ia / ea;
      gl.uniform4f(U.r, r.left, r.top, r.width, r.height);
      gl.uniform2f(U.sz, r.width, r.height);
      gl.uniform2f(U.crop, sx, sy);
      gl.uniform1f(U.rd, it.radius);
      gl.bindTexture(gl.TEXTURE_2D, it.tex);
      gl.drawElements(gl.TRIANGLES, INDEX_COUNT, gl.UNSIGNED_SHORT, 0);
    });
  }

  /* huruf judul naik/turun (dipotong overflow tiap kata), tanpa scramble */
  function letters(v) {
    var H = innerHeight, base = Math.max(-22, Math.min(22, v * 0.7));
    items.forEach(function (it) {
      if (!it.tn) return;
      if (v !== 0) {
        var r = it.tn.getBoundingClientRect();
        if (r.bottom < 0 || r.top > H) return;
      }
      for (var i = 0; i < it.chars.length; i++) {
        var off = base * (0.5 + (i % 4) * 0.25);
        it.chars[i].style.transform = Math.abs(off) < 0.05 ? '' : 'translateY(' + off.toFixed(1) + 'px)';
      }
    });
  }

  function scrambleVisible() {
    var H = innerHeight;
    items.forEach(function (it) {
      if (!it.meta || Math.random() > 0.08) return;
      var r = it.meta.getBoundingClientRect();
      if (r.top < H && r.bottom > 0) scramble(it);
    });
  }

  /* ---------- loop: jalan cuma saat ada gerakan ---------- */
  var raf = 0, last = scrollY, vel = 0;
  var mx = 0, my = 0, gx = 0, gy = 0, glowOn = false;

  function frame() {
    raf = 0;
    var y = scrollY, dy = y - last;
    last = y;
    vel += (dy - vel) * 0.15;
    if (dy === 0 && Math.abs(vel) < 0.05) vel = 0;
    var k = Math.max(-1, Math.min(1, vel / 50));

    gx += (mx - gx) * 0.12; gy += (my - gy) * 0.12;
    glow.style.transform = 'translate3d(' + gx.toFixed(1) + 'px,' + gy.toFixed(1) + 'px,0)';

    draw(k);
    letters(vel);
    if (Math.abs(vel) > 10) scrambleVisible();

    if (vel !== 0 || dy !== 0 || Math.abs(mx - gx) > 0.5 || Math.abs(my - gy) > 0.5) {
      raf = requestAnimationFrame(frame);
    }
  }
  function kick() { if (!raf) raf = requestAnimationFrame(frame); }

  function resize() {
    var d = Math.min(devicePixelRatio || 1, 2);
    cv.width = Math.round(innerWidth * d);
    cv.height = Math.round(innerHeight * d);
    if (gl) gl.viewport(0, 0, cv.width, cv.height);
    kick();
  }

  addEventListener('scroll', kick, { passive: true });
  addEventListener('resize', resize);
  addEventListener('pageshow', kick);
  addEventListener('mousemove', function (e) {
    mx = e.clientX; my = e.clientY;
    if (!glowOn) { gx = mx; gy = my; glowOn = true; glow.classList.add('on'); }
    kick();
  }, { passive: true });
  document.documentElement.addEventListener('mouseleave', function () {
    glowOn = false; glow.classList.remove('on');
  });

  resize();
})();
