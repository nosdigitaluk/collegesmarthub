<?php 
$title = 'გადახდები';
$paidCount = 0;
$unpaidCount = 0;
foreach ($rows as $row) {
    if ($row['amount'] !== null) $paidCount++;
    else $unpaidCount++;
}
?>

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold">ფიქსირებული გადახდები</h1>
        <p class="mt-1 text-sm text-slate-500"><?= !empty($readOnly) ? 'ჯგუფის მოსწავლეების გადახდების ნახვა.' : 'მოსწავლის თანხა კურსების გაკვეთილის ფასების ჯამით ივსება და შესაძლებელია რედაქტირება.' ?></p>
    </div>
    <form method="get" class="flex gap-2">
        <select name="group_id" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <?php if (empty($readOnly)): ?><option value="">ყველა ჯგუფი</option><?php endif; ?>
            <?php foreach ($groups as $group): ?>
                <option value="<?= (int) $group['id'] ?>" <?= (int) ($groupId ?? 0) === (int) $group['id'] ? 'selected' : '' ?>>
                    <?= e($group['group_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="month" name="month" value="<?= e($month) ?>" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white">გაფილტვრა</button>
    </form>
</div>

<div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
    <div class="rounded-lg border border-slate-200 bg-white p-4">
        <div class="text-xs font-medium text-slate-500 uppercase tracking-wider">გადახდილი</div>
        <div class="mt-1 text-2xl font-bold text-emerald-600"><?= $paidCount ?></div>
    </div>
    <div class="rounded-lg border border-slate-200 bg-white p-4">
        <div class="text-xs font-medium text-slate-500 uppercase tracking-wider">გადაუხდელი</div>
        <div class="mt-1 text-2xl font-bold text-amber-600"><?= $unpaidCount ?></div>
    </div>
</div>

<div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-500">
        <tr>
            <th class="px-5 py-3">სტუდენტი</th>
            <th class="px-5 py-3">ჯგუფი</th>
            <th class="px-5 py-3">მასწავლებელი</th>
            <th class="px-5 py-3">ფასი / გაკვეთილი</th>
            <th class="px-5 py-3">სესიები</th>
            <th class="px-5 py-3 w-40">თანხა</th>
            <th class="px-5 py-3">სტატუსი</th>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
        <?php foreach ($rows as $row): ?>
            <tr>
                <td class="px-5 py-3 font-medium">
                    <?php if (empty($readOnly)): ?><a href="<?= app_url('student/history/' . (int)$row['id']) ?>" class="hover:text-teal-700 hover:underline"><?php endif; ?>
                        <?= e($row['full_name']) ?>
                    <?php if (empty($readOnly)): ?></a><?php endif; ?>
                    <div class="text-xs text-slate-500"><?= e($row['personal_id']) ?></div>
                </td>
                <td class="px-5 py-3"><?= e($row['group_name'] ?? '') ?></td>
                <td class="px-5 py-3"><?= e($row['teacher_name'] ?? '') ?></td>
                <td class="px-5 py-3"><?= number_format((float)($row['lesson_price'] ?? 0), 2) ?> ₾</td>
                <td class="px-5 py-3">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold <?= (int)$row['sessions_count'] >= 8 ? 'text-red-600' : 'text-slate-700' ?>">
                            <?= (int)$row['sessions_count'] ?> სესია
                        </span>
                    </div>
                </td>
                <td class="px-5 py-3">
                    <?php if (!empty($readOnly)): ?>
                        <?= $row['amount'] !== null ? number_format((float)$row['amount'], 2) . ' ₾' : '—' ?>
                    <?php else: ?><form method="post" action="<?= app_url('student/payments') ?>" class="flex items-center gap-2">
                        <input type="hidden" name="student_id" value="<?= (int) $row['id'] ?>">
                        <input type="hidden" name="payment_month" value="<?= e($month) ?>">
                        <?php if ($groupId): ?>
                            <input type="hidden" name="group_id" value="<?= (int) $groupId ?>">
                        <?php endif; ?>
                        <input name="amount" type="number" step="0.01" min="0" value="<?= e((string) ($row['amount'] ?? $row['lesson_price'] ?? 0)) ?>" class="w-28 rounded-md border border-slate-300 px-3 py-2">
                        <button class="rounded-md bg-teal-600 px-3 py-2 text-xs font-semibold text-white">შენახვა</button>
                    </form><?php endif; ?>
                </td>
                <td class="px-5 py-3">
                    <?php if ($row['amount'] !== null): ?>
                        <div class="flex flex-col">
                            <span class="inline-flex items-center rounded-md bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20 w-fit">გადახდილია</span>
                            <span class="mt-1 text-[10px] text-slate-400"><?= date('d.m.Y', strtotime($row['payment_date'])) ?></span>
                        </div>
                    <?php elseif ((int)$row['total_attended'] >= (int)$row['total_purchased']): ?>
                        <span class="inline-flex items-center rounded-md bg-red-50 px-2 py-1 text-xs font-semibold text-red-700 ring-1 ring-inset ring-red-600/20">გადასახდელია</span>
                    <?php else: ?>
                        <span class="inline-flex items-center rounded-md bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">გადაუხდელია</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
