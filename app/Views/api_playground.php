<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Halaman untuk mengetes API pilot secara langsung.">
    <title>API Tester - Pilot Database</title>
    <style>
        :root {
            color-scheme: light;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #172033;
            background: #f3f6fb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 32px 16px;
        }

        main {
            max-width: 900px;
            margin: 0 auto;
        }

        h1 {
            margin: 0 0 8px;
            font-size: clamp(1.7rem, 4vw, 2.3rem);
        }

        .intro {
            margin: 0 0 24px;
            color: #526078;
            line-height: 1.6;
        }

        .panel {
            padding: 24px;
            border: 1px solid #dce3ee;
            border-radius: 14px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(23, 32, 51, .05);
        }

        .fields {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 16px;
            align-items: end;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-size: .9rem;
            font-weight: 650;
        }

        input, select, button {
            width: 100%;
            min-height: 42px;
            padding: 9px 11px;
            border: 1px solid #c8d2e1;
            border-radius: 8px;
            font: inherit;
        }

        button {
            border-color: #2457d6;
            background: #2457d6;
            color: #fff;
            font-weight: 650;
            cursor: pointer;
        }

        button:hover {
            background: #1948bd;
        }

        button:disabled {
            cursor: wait;
            opacity: .65;
        }

        .hint {
            margin: 14px 0 0;
            color: #526078;
            font-size: .9rem;
        }

        .result-heading {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
            margin: 26px 0 10px;
        }

        #request-url, #request-status {
            color: #526078;
            font-size: .9rem;
            overflow-wrap: anywhere;
        }

        pre {
            min-height: 160px;
            max-height: 520px;
            overflow: auto;
            margin: 0;
            padding: 16px;
            border-radius: 10px;
            background: #101827;
            color: #e6edf7;
            font: .88rem/1.55 ui-monospace, SFMono-Regular, Consolas, monospace;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .spec {
            margin-top: 20px;
            padding: 18px 22px;
            border-radius: 10px;
            background: #edf3ff;
            color: #263b63;
            line-height: 1.6;
        }

        .spec code {
            font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
        }

        @media (max-width: 520px) {
            body {
                padding: 20px 12px;
            }

            .panel {
                padding: 18px;
            }
        }
    </style>
</head>
<body>
<main>
    <h1>API Tester</h1>
    <p class="intro">
        Halaman ini memanggil API pada domain yang sama. Pilih resource, lalu
        jalankan GET untuk melihat respons JSON.
    </p>

    <section class="panel" aria-label="Pengaturan request API">
        <div class="fields">
            <div>
                <label for="resource">Resource</label>
                <select id="resource">
                    <option value="countries">Countries</option>
                    <option value="ranks">Ranks</option>
                    <option value="pilots">Pilots</option>
                </select>
            </div>
            <div>
                <label for="query">Pencarian (opsional)</label>
                <input id="query" type="search" placeholder="Contoh: Indonesia">
            </div>
            <div>
                <label for="record-id">ID detail (opsional)</label>
                <input id="record-id" type="number" min="1" step="1" placeholder="Contoh: 1">
            </div>
            <div>
                <button id="send" type="button">Kirim GET</button>
            </div>
        </div>
        <p class="hint">
            Isi ID untuk meminta detail satu data. Jika ID kosong, request mengambil daftar
            dan pencarian yang diisi akan dikirim sebagai parameter <code>?q=</code>.
        </p>

        <div class="result-heading">
            <strong>Hasil</strong>
            <span id="request-status">Belum ada request</span>
        </div>
        <div id="request-url" aria-live="polite"></div>
        <pre id="result" aria-live="polite">Respons API akan tampil di sini.</pre>
    </section>

    <aside class="spec">
        <strong>Endpoint yang tersedia</strong><br>
        <code>GET /api/countries</code>,
        <code>GET /api/ranks</code>, dan
        <code>GET /api/pilots</code> untuk daftar/pencarian.<br>
        Tambahkan <code>/{id}</code> untuk detail. Pencarian menggunakan
        <code>?q=kata</code>.
    </aside>
</main>

<script>
    const resourceInput = document.getElementById('resource');
    const queryInput = document.getElementById('query');
    const idInput = document.getElementById('record-id');
    const sendButton = document.getElementById('send');
    const statusOutput = document.getElementById('request-status');
    const urlOutput = document.getElementById('request-url');
    const resultOutput = document.getElementById('result');

    sendButton.addEventListener('click', async () => {
        const resource = resourceInput.value;
        const id = idInput.value.trim();
        const query = queryInput.value.trim();
        const url = new URL(`/api/${resource}`, window.location.origin);

        if (id !== '') {
            if (!/^[1-9]\d*$/.test(id)) {
                statusOutput.textContent = 'ID tidak valid';
                resultOutput.textContent = 'ID harus berupa bilangan bulat positif.';
                return;
            }

            url.pathname += `/${encodeURIComponent(id)}`;
        } else if (query !== '') {
            url.searchParams.set('q', query);
        }

        sendButton.disabled = true;
        statusOutput.textContent = 'Memuat...';
        urlOutput.textContent = `${window.location.origin}${url.pathname}${url.search}`;
        resultOutput.textContent = '';

        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const body = await response.text();
            const contentType = response.headers.get('content-type') || '';

            statusOutput.textContent = `HTTP ${response.status} · ${contentType || 'content-type tidak ada'}`;

            try {
                resultOutput.textContent = JSON.stringify(JSON.parse(body), null, 2);
            } catch {
                resultOutput.textContent = contentType.includes('text/html')
                    ? 'Server mengirim HTML, bukan JSON. Jika halaman berisi pemeriksaan JavaScript/cookie, respons berasal dari proteksi hosting, bukan endpoint API.\n\n'
                        + body.slice(0, 1200)
                    : body || '(Respons kosong)';
            }
        } catch (error) {
            statusOutput.textContent = 'Request gagal';
            resultOutput.textContent = error instanceof Error
                ? error.message
                : 'Terjadi kesalahan saat mengirim request.';
        } finally {
            sendButton.disabled = false;
        }
    });
</script>
</body>
</html>
