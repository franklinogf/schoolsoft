<?php
require_once __DIR__ . '/../app.php';

use Classes\Route;
use Classes\Session;

Session::is_logged();

$options = [
    [
        'title' => __("Opciones"),
        'buttons' => [
            [
                'name' => __("Cuentas por cobrar"),
                'desc' => __(''),
                'link' => 'billing/',
            ],
            [
                'name' => __("Cuentas a pagar"),
                'desc' => __(''),
                'link' => '',
            ],
            [
                'name' => __("Nomina"),
                'desc' => __(''),
                'link' => '',
            ],
        ],
    ],
    [
        'title' => __("Opciones"),
        'buttons' => [
            [
                'name' => __(""),
                'desc' => __(''),
                'link' => '',
            ],
            [
                'name' => __(""),
                'desc' => __(''),
                'link' => '',
            ],
            [
                'name' => __(""),
                'desc' => __(''),
                'link' => '',
                'target' => '',
            ],
        ],
    ],
];

?>
<!DOCTYPE html>
<html lang="<?= __LANG ?>">

<head>
    <meta content="text/html; charset=utf-8" http-equiv="Content-Type" />
    <?php
    $title = __("Contabilidad");
    Route::includeFile('/admin/includes/layouts/header.php');
    ?>
</head>

<body>
    <?php
    Route::includeFile('/admin/includes/layouts/menu.php');
    ?>
    <div class="container-md mt-md-3 mb-md-5 px-0">
        <h1 class="text-center my-3"><?= __("Contabilidad") ?></h1>

        <div class="row row-cols-1 row-cols-md-2 mx-2 mx-md-0 justify-content-around">

            <?php foreach ($options as $option): ?>
                <div class="col mb-4">
                    <fieldset class="border border-secondary rounded-bottom h-100 px-2">
                        <legend class="w-auto"><?= $option['title'] ?></legend>
                        <div class="pb-3">
                            <div class="row row-cols-2">
                                <?php foreach ($option['buttons'] as $button): ?>
                                    <div class="col mt-1">
                                        <a style="font-size: .8em;" title="<?= $button['desc'] ?>" <?= isset($button['target']) ? "target='{$button['target']}'" : '' ?> class="btn btn-primary btn-block" href="<?= $button['link'] ?>"><?= mb_strtoupper($button['name'], 'UTF-8') ?></a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </fieldset>
                </div>
            <?php endforeach ?>

        </div>
    </div>

    <?php
    Route::includeFile('/includes/layouts/scripts.php', true);
    ?>
</body>

</html>