<?php
$isLoggedIn = !empty($_SESSION['user_id']);
$role = $_SESSION['user_role'] ?? null;
$title = $title ?? 'Learning Center';
?>
<!doctype html>
<html lang="ka">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= app_url('public/css/style.css') ?>">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
<?php if ($isLoggedIn): ?>
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
            <div>
                <a href="<?= app_url('dashboard') ?>" class="text-lg font-semibold text-slate-950">Smart Hub</a>
                <p class="text-sm text-slate-500"><?= e($_SESSION['user_name']) ?> · <?= e($role) ?></p>
            </div>
            <nav class="flex flex-wrap gap-2 text-sm">
                <?php if ($role === 'admin'): ?>
                    <a class="rounded-md px-3 py-2 font-medium text-slate-700 hover:bg-slate-100" href="<?= app_url('dashboard') ?>">დეშბორდი</a>
                    <a class="rounded-md px-3 py-2 font-medium text-slate-700 hover:bg-slate-100" href="<?= app_url('teachers') ?>">მასწავლებლები</a>
                    <a class="rounded-md px-3 py-2 font-medium text-slate-700 hover:bg-slate-100" href="<?= app_url('groups') ?>">ჯგუფები</a>
                    <a class="rounded-md px-3 py-2 font-medium text-slate-700 hover:bg-slate-100" href="<?= app_url('students') ?>">სტუდენტები</a>
                    <a class="rounded-md px-3 py-2 font-medium text-slate-700 hover:bg-slate-100" href="<?= app_url('student/payments') ?>">გადახდები</a>
                <?php elseif ($role === 'teacher'): ?>
                    <a class="rounded-md px-3 py-2 font-medium text-slate-700 hover:bg-slate-100" href="<?= app_url('groups') ?>">ჩემი ჯგუფები</a>
                    <a class="rounded-md px-3 py-2 font-medium text-slate-700 hover:bg-slate-100" href="<?= app_url('student/payments') ?>">გადახდების ნახვა</a>
                <?php endif; ?>
                <a class="rounded-md px-3 py-2 font-medium text-slate-700 hover:bg-slate-100" href="<?= app_url('attendance') ?>">დასწრება</a>
                <a class="rounded-md bg-slate-900 px-3 py-2 font-medium text-white hover:bg-slate-700" href="<?= app_url('auth/logout') ?>">გასვლა</a>
            </nav>
        </div>
    </div>
<?php endif; ?>

<main class="<?= $isLoggedIn ? 'mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8' : '' ?>">
    <?= $content ?>
</main>
</body>
</html>
