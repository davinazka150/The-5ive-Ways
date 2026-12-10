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
</body>
</html>