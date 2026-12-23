<?php

return [
    /*
     * Kirim email notifikasi LANGSUNG saat proses berjalan (true), atau
     * setelah halaman selesai dikirim ke browser (false, bawaan; lebih cepat).
     *
     * Di hosting yang menghentikan proses tepat setelah respons terkirim
     * (mis. Wasmer / runtime WebAssembly), pilih true supaya email tetap terkirim.
     */
    'email_langsung' => (bool) env('NOTIFIKASI_EMAIL_LANGSUNG', false),
];
