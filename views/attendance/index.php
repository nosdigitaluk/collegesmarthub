<?php $title = 'დასწრება'; ?>
<div class="mb-6">
    <h1 class="text-2xl font-bold">დასწრების ჟურნალი</h1>
    <p class="mt-1 text-sm text-slate-500">მასწავლებელი ხედავს მხოლოდ საკუთარ ჯგუფებს, ადმინი კი ყველა ჯგუფს.</p>
</div>

<?php if (!empty($success)): ?>
    <div class="mb-6 rounded-md bg-green-50 p-4 text-sm text-green-700 border border-green-200">
        <div class="flex items-center gap-2">
            <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
            <span class="font-medium">შენახულია!</span> დასწრების ჟურნალი წარმატებით განახლდა.
        </div>
    </div>
<?php endif; ?>

<form method="get" class="mb-6 grid gap-4 rounded-lg border border-slate-200 bg-white p-5 sm:grid-cols-3">
    <div>
        <label class="mb-1 block text-sm font-medium">ჯგუფი</label>
        <select name="group_id" required class="w-full rounded-md border border-slate-300 px-3 py-2">
            <option value="">აირჩიეთ</option>
            <?php foreach ($groups as $group): ?>
                <option value="<?= (int) $group['id'] ?>" <?= (int) $groupId === (int) $group['id'] ? 'selected' : '' ?>>
                    <?= e($group['group_name'] . ' · ' . ($group['teacher_name'] ?? '')) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">თარიღი</label>
        <input type="date" name="date" value="<?= e($date) ?>" class="w-full rounded-md border border-slate-300 px-3 py-2">
    </div>
    <div class="flex items-end">
        <button class="w-full rounded-md bg-slate-900 px-4 py-2 font-semibold text-white">ჩვენება</button>
    </div>
</form>

<?php if ($groupId): ?>
    <form method="post" class="rounded-lg border border-slate-200 bg-white">
        <input type="hidden" name="group_id" value="<?= (int) $groupId ?>">
        <input type="hidden" name="lesson_date" value="<?= e($date) ?>">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold">სტუდენტების სია</h2>
        </div>
        <div class="divide-y divide-slate-100">
            <?php foreach ($students as $student): ?>
                <?php
                $known = array_key_exists($student['id'], $existing);
                $checked = !$known || (int) $existing[$student['id']] === 1;
                ?>
                <label class="flex items-center justify-between px-5 py-4">
                    <span>
                        <span class="block font-medium"><?= e($student['full_name']) ?></span>
                        <span class="text-xs text-slate-500"><?= e($student['personal_id']) ?></span>
                    </span>
                    <span class="flex items-center gap-3 text-sm text-slate-600">
                        <input type="hidden" name="student_ids[]" value="<?= (int) $student['id'] ?>">
                        <input type="checkbox" name="present[]" value="<?= (int) $student['id'] ?>" <?= $checked ? 'checked' : '' ?> class="h-5 w-5 rounded border-slate-300 text-teal-600">
                        დამსწრე
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="flex justify-end border-t border-slate-200 px-5 py-4">
            <button class="rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white">დასწრების შენახვა</button>
        </div>
    </form>
<?php endif; ?>
