</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand brand--light" href="<?= e(url('index.php')) ?>">
                <img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" width="30" height="30">
                <span>HostelFinder <b>GH</b></span>
            </a>
            <p>Verified student hostels, straight from the owner. No agent fees.</p>
        </div>
        <div>
            <h4>Students</h4>
            <a href="<?= e(url('hostels.php')) ?>">Find a hostel</a>
            <a href="<?= e(url('compare.php')) ?>">Compare hostels</a>
            <a href="<?= e(url('register.php')) ?>">Create an account</a>
        </div>
        <div>
            <h4>Hostel owners</h4>
            <a href="<?= e(url('register.php?role=owner')) ?>">List your hostel</a>
            <a href="<?= e(url('login.php')) ?>">Owner log in</a>
        </div>
        <div>
            <h4>Stay safe</h4>
            <p class="small">Only pay through HostelFinder GH. Never send money to an "agent" for a room you have not seen.</p>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &middot; Student project</span>
        <?php if (PAYMENT_MODE === 'sandbox'): ?><span>Payments run in sandbox mode: no real money is charged.</span><?php endif; ?>
        <a href="<?= e(url('uploads/demo/CREDITS.txt')) ?>">Photo credits</a>
    </div>
</footer>

</body>
</html>
