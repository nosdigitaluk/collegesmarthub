<?php
$isEdit = !empty($teacher);
$title = $isEdit ? 'მასწავლებლის რედაქტირება' : 'მასწავლებლის დამატება';
?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6">
        <h1 class="text-2xl font-bold"><?= e($title) ?></h1>
        <p class="mt-1 text-sm text-slate-500">სახელი, საგანი და ავტორიზაციის მონაცემები.</p>
    </div>
    <form method="post" class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">სახელი</label>
                <input name="name" required value="<?= e($teacher['name'] ?? '') ?>" class="w-full rounded-md border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">საგანი</label>
                <input name="subject" required value="<?= e($teacher['subject'] ?? '') ?>" class="w-full rounded-md border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">პაროლი</label>
                <input name="password" type="password" <?= !$isEdit ? 'required' : '' ?> class="w-full rounded-md border border-slate-300 px-3 py-2" placeholder="<?= $isEdit ? 'დატოვეთ ცარიელი თუ არ გსურთ შეცვლა' : '' ?>">
            </div>
            <?php if (!$isEdit): ?>
                <div>
                    <label class="mb-1 block text-sm font-medium">მეილი</label>
                    <input name="email" type="email" required class="w-full rounded-md border border-slate-300 px-3 py-2">
                </div>
            <?php endif; ?>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <a href="<?= app_url('teacher') ?>" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold">უკან</a>
            <button class="rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white">შენახვა</button>
        </div>
    </form>
</div>
