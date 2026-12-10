# Pilot Registry Overview

Pilot Registry adalah aplikasi fullstack untuk direktori profil pilot bersumber.

## Data

Setiap profil lokal menyimpan:

- QID/ID sumber.
- Nama.
- URL sumber publik.
- Referensi negara/rank/pirep/flight minutes bila tersedia.

Wikidata dipakai sebagai pencarian sumber. UI tidak mengklaim nama sebagai data nyata kecuali entitas Wikidata dapat ditelusuri.

## Alur operator

1. Login dengan `APP_ADMIN_PASSWORD`.
2. Cari nama pilot di panel Wikidata.
3. Pilih hasil dan simpan QID/URL.
4. Edit atau hapus profil lewat workspace.

## Integrasi

GSG dapat membaca jumlah profil melalui `GET /api/pilots` memakai bearer secret server-side. Pilot juga menampilkan Network overview sendiri yang memanggil GSG `/api/network/overview` dan Wisata `/api/places` server-side.
