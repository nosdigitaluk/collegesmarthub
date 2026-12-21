<?php
$isEdit = !empty($group);
$title = $isEdit ? 'ჯგუფის რედაქტირება' : 'ჯგუფის დამატება';
?>
<div class="mx-auto max-w-2xl">
    <div class="mb-6">
        <h1 class="text-2xl font-bold"><?= e($title) ?></h1>
        <p class="mt-1 text-sm text-slate-500">აირჩიეთ მასწავლებელი Dropdown-იდან.</p>
    </div>
    <form method="post" class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">ჯგუფის სახელი</label>
                <input name="group_name" required value="<?= e($group['group_name'] ?? '') ?>" class="w-full rounded-md border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">მასწავლებელი</label>
                <select name="teacher_id" required class="w-full rounded-md border border-slate-300 px-3 py-2">
                    <option value="">აირჩიეთ</option>
                    <?php foreach ($teachers as $teacher): ?>
                        <option value="<?= (int) $teacher['id'] ?>" <?= (int) ($group['teacher_id'] ?? 0) === (int) $teacher['id'] ? 'selected' : '' ?>>
                            <?= e($teacher['name'] . ' · ' . $teacher['subject']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">სესიების რაოდენობა (ლიმიტი)</label>
                <input type="number" name="session_limit" required value="<?= e($group['session_limit'] ?? '8') ?>" class="w-full rounded-md border border-slate-300 px-3 py-2">
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <a href="<?= app_url('group') ?>" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold">უკან</a>
            <button class="rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white">შენახვა</button>
        </div>
    </form>
</div>
