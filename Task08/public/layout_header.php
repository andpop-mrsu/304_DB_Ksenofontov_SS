<?php
/** @var string $pageTitle */
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; color: #222; }
        h1 { font-size: 1.5rem; }
        .error { color: #b00020; border: 1px solid #b00020; background: #fdecea; padding: .5rem .75rem; }
        .success { color: #1b5e20; border: 1px solid #1b5e20; background: #e8f5e9; padding: .5rem .75rem; }
        table { border-collapse: collapse; width: 100%; margin-top: 1rem; }
        th, td { border: 1px solid #444; padding: .4rem .75rem; text-align: left; vertical-align: top; }
        th { background: #eee; }
        tbody tr:nth-child(even) { background: #f7f7f7; }
        .actions a, .actions button {
            display: inline-block; margin: .1rem .25rem .1rem 0; font-size: .9rem;
            padding: .25rem .5rem; text-decoration: none; border: 1px solid #444;
            background: #fafafa; color: #222; cursor: pointer;
        }
        .actions a:hover, .actions button:hover { background: #eee; }
        form.data { max-width: 640px; margin-top: 1rem; }
        form.data label { display: block; margin-top: .75rem; font-weight: bold; }
        form.data input, form.data select { width: 100%; padding: .35rem; font-size: 1rem; }
        form.data button { margin-top: 1rem; font-size: 1rem; padding: .4rem 1rem; }
        .top-link { display: inline-block; margin-bottom: 1rem; }
        .field-note { color: #666; font-size: .85rem; margin-top: .25rem; }
    </style>
</head>
<body>