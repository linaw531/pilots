<?php
/** @var string $hubAppUrl */
/** @var string $wisataAppUrl */
/** @var list<array<string, mixed>> $pilots */
/** @var bool $storageAvailable */
/** @var string $sourceQuery */
/** @var list<array<string, string>> $sourceResults */
/** @var string|null $sourceError */
/** @var string|null $notice */
/** @var string|null $error */
/** @var array{pilots:int,wisataPlaces:?int,gsgSchedules:?int,wisataStatus:string,gsgStatus:string} $integration */
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Direktori pilot dengan profil yang bersumber dari Wikidata.">
    <title>GSG | Pilot Registry</title>
    <style>
        :root {
            color-scheme: light;
            font-family: "Avenir Next", Avenir, "Segoe UI", sans-serif;
            color: #1d2c32;
            background: #e9f0ed;
            --ink: #1d2c32;
            --muted: #64746e;
            --line: #c8d4ce;
            --green: #12695d;
            --coral: #c9563e;
        }

        * { box-sizing: border-box; }
        body { margin: 0; background: #e9f0ed; }
        .topbar, main, footer { width: min(100% - 48px, 1160px); margin: 0 auto; }
        .topbar { display: flex; min-height: 72px; align-items: center; justify-content: space-between; gap: 20px; border-bottom: 1px solid var(--line); }
        .brand { display: flex; align-items: center; gap: 11px; color: var(--ink); text-decoration: none; }
        .brand-mark { display: grid; width: 38px; aspect-ratio: 1; place-items: center; background: var(--green); color: white; font-family: Georgia, serif; font-size: 1.2rem; }
        .brand-name, .brand-subtitle { display: block; }
        .brand-name { font-size: .86rem; font-weight: 850; }
        .brand-subtitle { margin-top: 3px; color: var(--muted); font-size: .67rem; text-transform: uppercase; }
        nav { display: flex; flex-wrap: wrap; align-items: center; gap: 18px; }
        nav a { color: #33534d; font-size: .82rem; font-weight: 700; text-decoration: none; }
        nav a:hover, nav a:focus-visible { color: var(--coral); text-decoration: underline; text-underline-offset: 4px; }
        nav form { margin: 0; }
        nav button { border: 0; padding: 8px 0; background: transparent; color: var(--coral); font: inherit; font-size: .82rem; font-weight: 750; cursor: pointer; }
        main { padding: 31px 0 50px; }
        .page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 22px; padding-bottom: 22px; border-bottom: 1px solid var(--line); }
        .eyebrow, .section-kicker { margin: 0 0 9px; color: var(--green); font-size: .72rem; font-weight: 800; text-transform: uppercase; }
        h1 { margin: 0; font-family: Georgia, serif; font-size: 3.2rem; font-weight: 500; line-height: 1; }
        .intro { max-width: 580px; margin: 11px 0 0; color: var(--muted); line-height: 1.55; }
        .summary { min-width: 150px; padding: 13px 15px; border-left: 2px solid var(--coral); background: #fff; }
        .summary span, .summary strong { display: block; }
        .summary span { color: var(--muted); font-size: .7rem; text-transform: uppercase; }
        .summary strong { margin-top: 5px; font-family: Georgia, serif; font-size: 1.5rem; font-weight: 500; }
        .flash { margin: 17px 0 0; padding: 12px 14px; border-left: 3px solid var(--green); background: #dcece4; color: #224e44; }
        .flash.error { border-color: var(--coral); background: #f8eae4; color: #8c3d2c; }
        .directory-layout { display: grid; grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr); gap: 18px; align-items: start; margin-top: 25px; }
        .source-panel, .directory-panel { min-width: 0; padding: 19px; border: 1px solid var(--line); background: #fff; }
        .source-panel { background: #f9fbf8; }
        h2 { margin: 0; font-size: 1.25rem; }
        .panel-copy { margin: 7px 0 15px; color: var(--muted); font-size: .82rem; line-height: 1.5; }
        .search-form { display: flex; gap: 8px; }
        input, button { min-height: 41px; padding: 9px 11px; border: 1px solid #becdc7; border-radius: 3px; font: inherit; font-size: .83rem; }
        input { min-width: 0; flex: 1; background: #fff; color: var(--ink); }
        input:focus-visible, button:focus-visible, a:focus-visible, summary:focus-visible { outline: 3px solid rgba(201,86,62,.35); outline-offset: 2px; }
        button { background: var(--green); border-color: var(--green); color: white; font-weight: 750; cursor: pointer; }
        button:hover { background: #0e574d; }
        .source-list { display: grid; gap: 9px; margin-top: 14px; }
        .source-result { padding: 13px; border: 1px solid var(--line); background: #fff; }
        .source-result h3 { margin: 0; font-size: .95rem; }
        .source-result p { margin: 5px 0 10px; color: var(--muted); font-size: .78rem; line-height: 1.45; }
        .source-result a, .source-link { color: var(--green); font-size: .76rem; font-weight: 700; text-underline-offset: 3px; }
        .source-result form { margin-top: 10px; }
        .source-result button { width: 100%; min-height: 36px; margin-top: 8px; font-size: .77rem; }
        .results-heading { display: flex; align-items: baseline; justify-content: space-between; gap: 14px; margin-bottom: 12px; }
        .results-heading span { color: var(--muted); font-size: .77rem; }
        .pilot-list { display: grid; gap: 9px; }
        .pilot-record { padding: 15px; border: 1px solid var(--line); border-left: 3px solid var(--green); background: #fff; }
        .record-main { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; }
        .record-id { color: var(--green); font-size: .7rem; font-weight: 800; text-transform: uppercase; }
        .pilot-record h3 { margin: 5px 0 3px; font-family: Georgia, serif; font-size: 1.22rem; font-weight: 500; }
        .record-meta { margin: 0; color: var(--muted); font-size: .78rem; }
        .record-actions { display: flex; flex: 0 0 auto; align-items: center; gap: 12px; }
        details summary { color: var(--green); font-size: .76rem; font-weight: 750; cursor: pointer; }
        .record-actions form { margin: 0; }
        .delete-button { min-height: 30px; padding: 4px 8px; border-color: #e3c2b9; background: transparent; color: var(--coral); font-size: .73rem; }
        .edit-form { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--line); }
        .edit-form label { display: block; margin-bottom: 5px; color: var(--muted); font-size: .7rem; font-weight: 700; }
        .edit-form input { width: 100%; }
        .edit-form .wide { grid-column: 1 / -1; }
        .edit-form button { width: 100%; }
        .empty-state { padding: 25px 15px; border: 1px dashed #bfcfc8; color: var(--muted); font-size: .85rem; line-height: 1.5; text-align: center; }
        .network-strip { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1px; margin: 18px 0 0; border: 1px solid var(--line); background: var(--line); }
        .network-cell { min-height: 94px; padding: 14px 15px; background: #fff; }
        .network-cell span, .network-cell strong { display: block; }
        .network-cell span { color: var(--muted); font-size: .68rem; text-transform: uppercase; }
        .network-cell strong { margin-top: 7px; color: var(--green); font-family: Georgia, serif; font-size: 1.18rem; font-weight: 500; }
        .network-cell em { display: block; margin-top: 4px; color: var(--muted); font-size: .72rem; font-style: normal; }
        .attribution { margin: 19px 0 0; color: var(--muted); font-size: .73rem; line-height: 1.5; }
        footer { padding: 15px 0 28px; border-top: 1px solid var(--line); color: var(--muted); font-size: .73rem; }
        @media (max-width: 850px) { .directory-layout { grid-template-columns: 1fr; } }
        @media (max-width: 600px) {
            .topbar, main, footer { width: min(100% - 30px, 1160px); }
            .topbar { align-items: flex-start; flex-direction: column; padding: 13px 0; gap: 12px; }
            nav { width: 100%; justify-content: space-between; gap: 10px; }
            .page-heading { align-items: flex-start; flex-direction: column; }
            h1 { font-size: 2.45rem; }
            .summary { width: 100%; }
            .source-panel, .directory-panel { padding: 14px; }
            .search-form { flex-direction: column; }
            .search-form button { width: 100%; }
            .record-main { flex-direction: column; }
            .record-actions { width: 100%; justify-content: space-between; }
            .edit-form { grid-template-columns: 1fr; }
            .network-strip { grid-template-columns: 1fr; }
            .edit-form .wide { grid-column: auto; }
        }
    </style>
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= esc(site_url(), 'attr') ?>" aria-label="Pilot Registry">
        <span class="brand-mark">P</span>
        <span><span class="brand-name">PILOT REGISTRY</span><span class="brand-subtitle">Public profile directory</span></span>
    </a>
    <nav aria-label="Navigasi sistem">
        <a href="<?= esc($hubAppUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer">GSG Flight Desk ↗</a>
        <a href="<?= esc($wisataAppUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer">Wisata ↗</a>
        <form method="post" action="<?= esc(site_url('logout'), 'attr') ?>"><?= csrf_field() ?><button type="submit">Keluar</button></form>
    </nav>
</header>
<main>
    <section class="page-heading">
        <div>
            <p class="eyebrow">Direktori / Sumber publik</p>
            <h1>Registri pilot</h1>
            <p class="intro">Cari entitas pilot publik di Wikidata, lalu simpan profil yang memiliki rujukan. Tidak ada daftar contoh.</p>
        </div>
        <div class="summary"><span>Profil bersumber</span><strong><?= count($pilots) ?></strong></div>
    </section>

    <?php if (is_string($notice) && $notice !== ''): ?><p class="flash" role="status"><?= esc($notice) ?></p><?php endif ?>
    <?php if (is_string($error) && $error !== ''): ?><p class="flash error" role="alert"><?= esc($error) ?></p><?php endif ?>
    <?php if (! $storageAvailable): ?><p class="flash error" role="alert">Database belum tersambung atau migrasi Pilot Registry belum dijalankan. Hasil Wikidata dapat dicari, tetapi belum dapat disimpan.</p><?php endif ?>

    <section class="network-strip" aria-label="Ringkasan lintas aplikasi">
        <article class="network-cell"><span>Pilot Registry</span><strong><?= esc((string) $integration['pilots']) ?> profil lokal</strong><em>Data aplikasi ini</em></article>
        <article class="network-cell"><span>Wisata</span><strong><?= $integration['wisataPlaces'] === null ? '—' : esc((string) $integration['wisataPlaces']) ?> tempat</strong><em><?= esc($integration['wisataStatus']) ?></em></article>
        <article class="network-cell"><span>GSG Flight Desk</span><strong><?= $integration['gsgSchedules'] === null ? '—' : esc((string) $integration['gsgSchedules']) ?> jadwal</strong><em><?= esc($integration['gsgStatus']) ?></em></article>
    </section>

    <div class="directory-layout">
        <section class="source-panel" aria-labelledby="source-title">
            <p class="section-kicker">Wikidata / External source</p>
            <h2 id="source-title">Temukan profil publik</h2>
            <p class="panel-copy">Hasil dibatasi pada entitas yang memiliki pekerjaan “airline pilot”. Pilih sumber lalu tambahkan ke registri.</p>
            <form class="search-form" method="get" action="<?= esc(site_url(), 'attr') ?>">
                <input name="source" value="<?= esc($sourceQuery, 'attr') ?>" minlength="2" maxlength="80" placeholder="Cari nama pilot" aria-label="Cari pilot publik" required>
                <button type="submit">Cari sumber</button>
            </form>
            <?php if (is_string($sourceError) && $sourceError !== ''): ?><p class="flash error" role="alert"><?= esc($sourceError) ?></p><?php endif ?>
            <?php if ($sourceQuery !== '' && $sourceResults === [] && $sourceError === null): ?>
                <p class="empty-state">Tidak ada profil yang cocok dengan pencarian ini.</p>
            <?php endif ?>
            <?php if ($sourceResults !== []): ?>
                <div class="source-list">
                    <?php foreach ($sourceResults as $person): ?>
                        <article class="source-result">
                            <h3><?= esc($person['name']) ?></h3>
                            <p><?= esc($person['description'] ?: 'Entitas pekerjaan pilot di Wikidata.') ?></p>
                            <a href="<?= esc($person['source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= esc($person['pilot_id']) ?> · Buka sumber ↗</a>
                            <form method="post" action="<?= esc(site_url('records'), 'attr') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="pilot_id" value="<?= esc($person['pilot_id'], 'attr') ?>">
                                <input type="hidden" name="name" value="<?= esc($person['name'], 'attr') ?>">
                                <input type="hidden" name="source_url" value="<?= esc($person['source_url'], 'attr') ?>">
                                <button type="submit">Tambah ke registri</button>
                            </form>
                        </article>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
            <details style="margin-top:16px">
                <summary>Tambah profil bersumber manual</summary>
                <form class="edit-form" method="post" action="<?= esc(site_url('records'), 'attr') ?>">
                    <?= csrf_field() ?>
                    <div><label for="manual-pilot-id">ID sumber</label><input id="manual-pilot-id" name="pilot_id" maxlength="20" required></div>
                    <div><label for="manual-pilot-name">Nama</label><input id="manual-pilot-name" name="name" required></div>
                    <div class="wide"><label for="manual-pilot-source">URL sumber publik</label><input id="manual-pilot-source" name="source_url" type="url" required></div>
                    <button class="wide" type="submit">Simpan profil</button>
                </form>
            </details>
            <p class="attribution">Sumber: Wikidata, data terstruktur CC0. Profil lokal menyimpan QID dan URL sumber untuk penelusuran.</p>
        </section>

        <section class="directory-panel" aria-labelledby="directory-title">
            <div class="results-heading"><h2 id="directory-title">Pilot tersimpan</h2><span><?= count($pilots) ?> profil</span></div>
            <div class="pilot-list">
                <?php if ($pilots === []): ?>
                    <div class="empty-state">Registri masih kosong. Cari profil Wikidata di panel sebelah, atau tambahkan profil dengan URL sumbernya.</div>
                <?php else: ?>
                    <?php foreach ($pilots as $pilot): ?>
                        <article class="pilot-record">
                            <div class="record-main">
                                <div>
                                    <span class="record-id"><?= esc($pilot['pilot_id']) ?></span>
                                    <h3><?= esc($pilot['name']) ?></h3>
                                    <p class="record-meta"><?= esc($pilot['country_name'] ?? 'Negara tidak dicantumkan') ?><?= ! empty($pilot['rank_name']) ? ' · ' . esc($pilot['rank_name']) : '' ?></p>
                                    <a class="source-link" href="<?= esc($pilot['source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Rujukan publik ↗</a>
                                </div>
                                <div class="record-actions">
                                    <details>
                                        <summary>Edit profil</summary>
                                        <form class="edit-form" method="post" action="<?= esc(site_url('records/' . (int) $pilot['id'] . '/update'), 'attr') ?>">
                                            <?= csrf_field() ?>
                                            <div><label>QID</label><input name="pilot_id" value="<?= esc($pilot['pilot_id'], 'attr') ?>" readonly></div>
                                            <div><label>Nama</label><input name="name" value="<?= esc($pilot['name'], 'attr') ?>" required></div>
                                            <div class="wide"><label>URL sumber</label><input type="url" name="source_url" value="<?= esc($pilot['source_url'], 'attr') ?>" required></div>
                                            <button class="wide" type="submit">Simpan perubahan</button>
                                        </form>
                                    </details>
                                    <form method="post" action="<?= esc(site_url('records/' . (int) $pilot['id'] . '/delete'), 'attr') ?>"><?= csrf_field() ?><button class="delete-button" type="submit">Hapus</button></form>
                                </div>
                            </div>
                        </article>
                    <?php endforeach ?>
                <?php endif ?>
            </div>
        </section>
    </div>
</main>
<footer>Profil pilot publik · Rujukan data selalu ditampilkan bersama rekaman.</footer>
</body>
</html>