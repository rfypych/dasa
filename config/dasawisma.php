<?php

return [

    /*
     * Folder tempat penjadwal menyimpan cadangan harian. Bila kosong,
     * dipakai storage/app/cadangan. Isi DASAWISMA_FOLDER_CADANGAN untuk
     * memindahkan cadangan ke disk lain, misalnya folder yang disalin
     * otomatis ke komputer desa.
     */
    'folder_cadangan' => env('DASAWISMA_FOLDER_CADANGAN'),

];
