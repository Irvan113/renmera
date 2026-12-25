<?php

return [

    /*
    | Folder penyimpanan cadangan. Isi BACKUP_PATH di .env dengan folder di drive lain,
    | karena cadangan di drive yang sama ikut hilang bila drive itu rusak.
    */
    'path' => env('BACKUP_PATH') ?: storage_path('app/cadangan'),

    /* Jumlah berkas database yang disimpan. Yang paling lama dihapus. */
    'keep' => max(1, (int) env('BACKUP_KEEP', 30)),

];
