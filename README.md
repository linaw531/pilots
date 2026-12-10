# Pilot Registry

Pilot Registry adalah aplikasi fullstack untuk mencari profil pilot publik Wikidata dan mengelola record bersumber dari UI operator.

## Jalankan

```bash
cp .env.example .env
php spark migrate --all
php spark serve --host 127.0.0.1 --port 8081
```

Login operator: http://localhost:8081/login

## Fitur

- Pencarian entitas pilot publik melalui Wikidata.
- Penyimpanan nama, QID, dan URL sumber.
- CRUD profil pilot melalui form operator.
- API compatibility untuk klien eksternal.
- Network overview yang membaca GSG dan Wisata server-side.
- Token Bearer tidak ditampilkan di UI.

## Dokumentasi

- [Overview](docs/OVERVIEW.md)
- [API compatibility](docs/API.md)
- [Neon/Railway](docs/DEPLOYMENT.md)
- [Arsitektur workspace](../docs/ARCHITECTURE.md)
