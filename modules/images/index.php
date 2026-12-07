<?php
// Modul Database Gambar dinonaktifkan sesuai kebijakan navigasi baru.
// File dan data lama tetap disimpan agar tidak ada kehilangan data.
http_response_code(404);
exit('Modul Database Gambar sudah dinonaktifkan.');
