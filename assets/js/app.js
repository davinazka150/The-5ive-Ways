// Menu toggle
const menu = document.getElementById('menu');
const mb = document.getElementById('mb');
const mx = document.getElementById('mx');

function closeMenu() {
    if (!menu) return;
    menu.classList.remove('open');
    if (mb) mb.setAttribute('aria-expanded', 'false');
}

if (mb && menu) {
    mb.onclick = () => {
        menu.classList.add('open');
        mb.setAttribute('aria-expanded', 'true');
    };
}
if (mx) mx.onclick = closeMenu;
addEventListener('keydown', e => { if (e.key === 'Escape') closeMenu(); });

// Scroll reveal animation
const RM = matchMedia('(prefers-reduced-motion:reduce)').matches;
if (!RM && 'IntersectionObserver' in window) {
    const IO = new IntersectionObserver(es => {
        es.forEach(en => {
            if (!en.isIntersecting) return;
            IO.unobserve(en.target);
            requestAnimationFrame(() => en.target.classList.add('in'));
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -8% 0px' });

    // Halaman dengan class no-reveal (mis. catalog) punya animasi sendiri, reveal konten dilewati
    const NO_RV = document.body.classList.contains('no-reveal');
    const RV = (NO_RV ? '' : '#app .card,#app .wc,#app .hero-row,#app .filters,#app .pd>*,#app .cw>*,#app .wl,#app .grid2>*,#app .head>.cap,#app .cta .pill,#app .cta .cap,') + 'footer .fgrid>*';
    document.querySelectorAll(RV).forEach((el, i) => {
        el.style.setProperty('--rd', (Math.min(i % 5, 5) * 0.08) + 's');
        el.classList.add('rv');
        IO.observe(el);
    });
}

// ===== INTERACTIVE 5 WAYS LOGO PHYSICS =====
const patWrap = document.getElementById('pat-wrap');
const patCanvas = document.getElementById('pat-canvas');

if (patWrap && patCanvas && typeof Matter !== 'undefined') {
    const { Engine, Render, Runner, Bodies, Body, Composite } = Matter;

    const width = patWrap.clientWidth;
    const height = patWrap.clientHeight;

    const engine = Engine.create();
    const render = Render.create({
        canvas: patCanvas,
        engine: engine,
        options: {
            width: width,
            height: height,
            background: '#ffffff',
            wireframes: false
        }
    });

    // Lantai (super lebar 10000px) & tembok kiri-kanan tak terlihat
    const wallOpts = { isStatic: true, render: { visible: false } };
    const ground = Bodies.rectangle(width / 2, height + 30, 10000, 60, wallOpts);
    const leftWall = Bodies.rectangle(-30, height / 2, 60, height * 3, wallOpts);
    const rightWall = Bodies.rectangle(width + 30, height / 2, 60, height * 3, wallOpts);
    Composite.add(engine.world, [ground, leftWall, rightWall]);

    // Lingkaran tak terlihat yang ngikutin kursor
    const cursorBody = Bodies.circle(-200, -200, 35, {
        isStatic: true,
        render: { visible: false }
    });
    Composite.add(engine.world, cursorBody);

    patWrap.addEventListener('mousemove', (e) => {
        const rect = patCanvas.getBoundingClientRect();
        Body.setPosition(cursorBody, {
            x: e.clientX - rect.left,
            y: e.clientY - rect.top
        });
    });

    patWrap.addEventListener('mouseleave', () => {
        Body.setPosition(cursorBody, { x: -200, y: -200 });
    });

    patWrap.addEventListener('touchmove', (e) => {
        const rect = patCanvas.getBoundingClientRect();
        const touch = e.touches[0];
        Body.setPosition(cursorBody, {
            x: touch.clientX - rect.left,
            y: touch.clientY - rect.top
        });
    }, { passive: true });

    Render.run(render);
    const runner = Runner.create();
    Runner.run(runner, engine);

    let hasDropped = false;
    function dropLogos() {
        if (hasDropped) return;
        hasDropped = true;

        const img = new Image();
        img.src = 'assets/v3_variasi_per_lengan.png'; // Pastikan nama file PNG sesuai

        img.onload = () => {
            const totalLogos = 45;
            for (let i = 0; i < totalLogos; i++) {
                setTimeout(() => {
                    const targetSize = 75 + Math.random() * 20;
                    const scale = targetSize / img.width;
                    const x = 60 + Math.random() * (width - 120);
                    const y = -60 - Math.random() * 150;

                    const star = Bodies.circle(x, y, targetSize * 0.42, {
                        restitution: 0.35,
                        friction: 0.4,
                        angle: Math.random() * Math.PI * 2,
                        render: {
                            sprite: {
                                texture: img.src,
                                xScale: scale,
                                yScale: scale
                            }
                        }
                    });
                    Composite.add(engine.world, star);
                }, i * 30);
            }
        };
    }

    if ('IntersectionObserver' in window) {
        const patObserver = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting) {
                dropLogos();
                patObserver.disconnect();
            }
        }, { threshold: 0.2 });
        patObserver.observe(patWrap);
    } else {
        dropLogos();
    }

    // Auto-resize biar tidak gepeng saat ukuran window diubah
    window.addEventListener('resize', () => {
        const newWidth = patWrap.clientWidth;
        const newHeight = patWrap.clientHeight;

        render.canvas.width = newWidth;
        render.canvas.height = newHeight;
        render.options.width = newWidth;
        render.options.height = newHeight;
        render.bounds.max.x = newWidth;
        render.bounds.max.y = newHeight;

        Body.setPosition(ground, { x: newWidth / 2, y: newHeight + 30 });
        Body.setPosition(rightWall, { x: newWidth + 30, y: newHeight / 2 });
    });
}

// ===== SMOOTH WHEEL SCROLL =====
let cur = scrollY, tgt = scrollY, rafId = 0;
const syncScroll = () => { cur = tgt = scrollY; };
const maxY = () => document.documentElement.scrollHeight - innerHeight;

const tick = () => {
    cur += (tgt - cur) * 0.12; // Makin kecil angkanya (misal 0.08), makin berat/lambat
    if (Math.abs(tgt - cur) < 0.5) cur = tgt;
    scrollTo(0, cur);
    rafId = Math.abs(tgt - cur) >= 0.5 ? requestAnimationFrame(tick) : 0;
};

if (!RM && matchMedia('(pointer:fine)').matches) {
    addEventListener('wheel', e => {
        if (e.ctrlKey || (menu && menu.classList.contains('open'))) return;
        e.preventDefault();
        const d = e.deltaMode === 1 ? e.deltaY * 40 : e.deltaY;
        tgt = Math.max(0, Math.min(maxY(), tgt + d));
        if (!rafId) rafId = requestAnimationFrame(tick);
    }, { passive: false });

    addEventListener('scroll', () => {
        if (!rafId && Math.abs(scrollY - cur) > 1) syncScroll();
    }, { passive: true });
}

// ===== LIHAT / SEMBUNYIKAN PASSWORD =====
document.querySelectorAll('.pw .pwt').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = btn.parentElement.querySelector('input');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show);
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        btn.classList.toggle('on', show);
    });
});
