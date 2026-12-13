<?php
function load_sql_files($folder) {

    $sql_files = [];

    // pastikan folder ada
    if (!is_dir($folder)) {
        return $sql_files;
    }

    // scan semua file
    $files = scandir($folder);

    foreach ($files as $file) {

        // skip . dan ..
        if ($file === '.' || $file === '..') continue;

        $full_path = $folder . $file;

        // hanya file .sql
        if (is_file($full_path) && pathinfo($full_path, PATHINFO_EXTENSION) === 'sql') {
            $sql_files[] = $full_path;
        }
    }

    return $sql_files;
}