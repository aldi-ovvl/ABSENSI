import express from 'express';
import path from 'path';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const app = express();
const PORT = Number(process.env.PORT) || 3000;
const HOST = '0.0.0.0';
const STATIC_DIR = path.join(__dirname, 'Desain Website Presensi Mahasiswa-project (11)');

app.get('/admin', (_req, res) => {
  res.redirect('/Main.dc.html');
});

app.get('/dosen', (_req, res) => {
  res.redirect('/Dosen.dc.html');
});

app.get('/mahasiswa', (_req, res) => {
  res.redirect('/Mahasiswa.dc.html');
});

app.use(express.static(STATIC_DIR, { index: 'index.html' }));

app.use((_req, res) => {
  res.sendFile(path.join(STATIC_DIR, 'index.html'));
});

app.listen(PORT, HOST, () => {
  console.log(`PRESENSI UJMK server listening on http://${HOST}:${PORT}`);
});
