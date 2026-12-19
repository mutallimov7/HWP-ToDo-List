<?php /** @var string[] $extraScripts */ ?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <p>&copy; <?= date('Y') ?> Task Manager · PHP &amp; MySQL</p>
        <p>Created by Eldar Mutallimov</p>
    </div>
</footer>

<script src="assets/js/vendor/jquery-3.7.1.min.js"></script>
<script src="assets/js/app.js"></script>
<?php foreach ($extraScripts ?? [] as $script) { ?>
    <script src="<?= h($script) ?>"></script>
<?php } ?>
</body>
</html>
