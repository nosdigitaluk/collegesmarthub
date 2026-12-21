<?php $title = 'სტუდენტები'; ?>
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold">სტუდენტები</h1>
        <p class="mt-1 text-sm text-slate-500">რეგისტრაცია პირადი ნომრით და ჯგუფზე მიბმით.</p>
    </div>
    <a href="<?= app_url('student/create') ?>" class="rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">დამატება</a>
</div>

<div class="mb-4">
    <form method="get" action="<?= app_url('student') ?>" class="flex gap-2">
        <select name="group_id" class="rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none">
            <option value="">ყველა ჯგუფი</option>
            <?php foreach ($groups as $group): ?>
                <option value="<?= (int) $group['id'] ?>" <?= (int) ($groupId ?? 0) === (int) $group['id'] ? 'selected' : '' ?>>
                    <?= e($group['group_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="q" value="<?= e($search ?? '') ?>" placeholder="ძებნა: სახელი, პირადი ნომერი, ტელეფონი..." class="w-full max-w-sm rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none">
        <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">ძებნა</button>
        <?php if (!empty($search) || !empty($groupId)): ?>
            <a href="<?= app_url('student') ?>" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">გასუფთავება</a>
        <?php endif; ?>
    </form>
</div>

<div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-500">
        <tr><th class="px-5 py-3">სტუდენტი</th><th class="px-5 py-3">პირადი ნომერი</th><th class="px-5 py-3">ტელეფონი</th><th class="px-5 py-3">კურსი / ფასი</th><th class="px-5 py-3">სტატუსი</th><th class="px-5 py-3"></th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
        <?php foreach ($students as $student): ?>
            <tr>
                <td class="px-5 py-3 font-medium"><?= e($student['full_name']) ?><div class="text-xs text-slate-500"><?= e($student['email'] ?? '') ?></div></td>
                <td class="px-5 py-3"><?= e($student['personal_id']) ?></td>
                <td class="px-5 py-3"><?= e($student['phone']) ?></td>
                <td class="px-5 py-3"><?= e($student['group_name'] ?? '') ?></td>
                <td class="px-5 py-3"><?= e($student['status']) ?></td>
                <td class="px-5 py-3 text-right">
                    <a class="font-medium text-blue-600" href="<?= app_url('student/history/' . $student['id']) ?>">ისტორია</a>
                    <a class="font-medium text-teal-700" href="<?= app_url('student/edit/' . $student['id']) ?>">რედაქტირება</a>
                    <a class="ml-4 font-medium text-red-600" href="<?= app_url('student/delete/' . $student['id']) ?>" onclick="return confirm('წავშალოთ ჩანაწერი?')">წაშლა</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
