<?php
/** @var string|null $error */
/** @var bool $passwordConfigured */
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GSG Pilot Registry | Operator</title>
    <style>
        :root { color-scheme: light; font-family: "Avenir Next", Avenir, "Segoe UI", sans-serif; color: #182b36; background: #e9f0ed; }
        * { box-sizing: border-box; }
        body { display: grid; min-height: 100vh; margin: 0; place-items: center; padding: 22px; }
        main { width: min(100%, 430px); padding: 32px; border: 1px solid #bfd0ca; background: #fff; box-shadow: 12px 12px 0 #c9d8d1; }
        .mark { color: #12695d; font-size: .78rem; font-weight: 800; text-transform: uppercase; }
        h1 { margin: 34px 0 8px; font-family: Georgia, serif; font-size: 2.2rem; font-weight: 500; }
        p { color: #64746e; line-height: 1.55; }
        label { display: block; margin: 25px 0 7px; font-size: .84rem; font-weight: 700; }
        input, button { width: 100%; min-height: 46px; padding: 10px 12px; border: 1px solid #becdc7; border-radius: 3px; font: inherit; }
        button { margin-top: 15px; border-color: #12695d; background: #12695d; color: white; font-weight: 750; cursor: pointer; }
        .error { padding: 10px; border-left: 3px solid #c7563c; background: #f8ece5; color: #8c3d2c; }
        @media (max-width: 480px) { main { padding: 24px; } }
    </style>
</head>
<body>
<main>
    <span class="mark">Pilot Registry / GSG</span>
    <h1>Ruang kerja pilot</h1>
    <p>Masuk untuk mengelola profil dan referensi pilot.</p>
    <?php if (! $passwordConfigured): ?>
        <p class="error">Atur APP_ADMIN_PASSWORD minimal 16 karakter pada environment server.</p>
    <?php elseif (is_string($error) && $error !== ''): ?>
        <p class="error" role="alert"><?= esc($error) ?></p>
    <?php endif ?>
    <form method="post" action="<?= esc(site_url('login'), 'attr') ?>">
        <?= csrf_field() ?>
        <label for="password">Kata sandi operator</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="submit">Masuk ke registri</button>
    </form>
</main>
</body>
</html>