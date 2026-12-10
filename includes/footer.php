</main>
<footer>
    <div class="fgrid">
        <div>
            <h4>Studio</h4><p>Jl. Contoh No. 5<br>Jakarta, Indonesia</p>
            <h4>Social</h4><p>Instagram<br>TikTok<br>WhatsApp</p>
        </div>
        <div>
            <h4>General enquiries</h4><p>hello@the5iveways.id</p>
            <h4>Wholesale</h4><p>business@the5iveways.id</p>
        </div>
        <div>
            <h2 style="font-size:clamp(34px,4vw,60px)">Get the next drop first</h2>
            <form class="nl" action="subscribe.php" method="POST">
                <input type="email" name="email" placeholder="Your email" aria-label="Your email" required>
                <button type="submit" aria-label="Subscribe">→</button>
            </form>
        </div>
    </div>
    <div class="fine"><span>©2026 The 5ive Ways</span><a href="#">Back to top ↑</a></div>
</footer>
<script src="https://cdnjs.cloudflare.com/ajax/libs/matter-js/0.19.0/matter.min.js"></script>
<script src="assets/js/app.js"></script>
<?php foreach ((array)($extraJs ?? []) as $js): ?>
<script src="<?= htmlspecialchars($js) ?>"></script>
<?php endforeach; ?>
<script>
/* Tombol lihat/sembunyikan password (login & register) */
document.querySelectorAll('.af input[type="password"]').forEach(function (input) {
    var wrap = document.createElement('span');
    wrap.className = 'pw-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    var eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    var eyeOff = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M17.9 17.9A10.9 10.9 0 0 1 12 19C5.6 19 2 12 2 12a18 18 0 0 1 4.1-5.1M9.9 5.2A10 10 0 0 1 12 5c6.4 0 10 7 10 7a18 18 0 0 1-2.2 3.2M1 1l22 22"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pw-toggle';
    btn.setAttribute('aria-label', 'Show password');
    btn.innerHTML = eye;
    wrap.appendChild(btn);

    btn.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = show ? eyeOff : eye;
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
});
</script>
</body>
</html>