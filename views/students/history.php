<?php $title = 'დასწრების ისტორია - ' . e($student['full_name']); ?>
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold"><?= e($student['full_name']) ?></h1>
        <p class="mt-1 text-sm text-slate-500"><?= !empty($scopeGroup) ? 'ჯგუფის „' . e($scopeGroup['group_name']) . '“ დასწრების, გაკვეთილის ფასისა და ცვლილებების ისტორია.' : 'დასწრების ისტორია ჟურნალის მიხედვით.' ?></p>
    </div>
    <form method="get" action="<?= app_url('student/history/' . $student['id']) ?>" class="flex gap-2">
        <input type="month" name="month" value="<?= e($month) ?>" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white">გაფილტვრა</button>
    </form>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-1">
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-800 mb-4">ინფორმაცია</h3>
            <div class="space-y-3 text-sm">
                <p><span class="text-slate-500">პირადი ნომერი:</span> <?= e($student['personal_id']) ?></p>
                <p><span class="text-slate-500">ტელეფონი:</span> <?= e($student['phone']) ?></p>
                <p><span class="text-slate-500">სტატუსი:</span> 
                    <span class="rounded-full px-2 py-0.5 text-xs font-medium <?= $student['status'] === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>">
                        <?= e($student['status']) ?>
                    </span>
                </p>
                <p><span class="text-slate-500">მიმდინარე სესიები:</span> 
                    <span class="font-semibold <?= (int)$student['sessions_count'] >= (int)($student['session_limit'] ?? 8) ? 'text-red-600' : 'text-slate-800' ?>">
                        <?= !empty($readOnly) ? (int)$scopeSessionCount : (int)$student['sessions_count'] ?> / <?= !empty($scopeGroup) ? (int)($scopeGroup['session_limit'] ?? 8) : (int)($student['session_limit'] ?? 8) ?>
                    </span>
                </p>
            </div>
            <div class="mt-5 border-t border-slate-200 pt-4">
                <h3 class="mb-3 font-semibold text-slate-800">კურსები და მიმდინარე ფასი</h3>
                <div class="space-y-2 text-sm">
                    <?php if (empty($studentGroups)): ?><p class="text-slate-400">კურსი მიბმული არ არის</p><?php endif; ?>
                    <?php foreach ($studentGroups as $enrollment): ?>
                        <?php foreach ($groups ?? [] as $group): if ((int)$group['id'] !== (int)$enrollment['group_id']) continue; ?>
                            <p class="flex justify-between gap-2"><span><?= e($group['group_name']) ?></span><strong><?= number_format((float)$enrollment['lesson_price'], 2) ?> ₾</strong></p>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="mt-6">
                <a href="<?= !empty($scopeGroup) ? app_url('group/history/' . $scopeGroup['id']) : app_url('student') ?>" class="text-sm font-medium text-teal-700 hover:underline">← <?= !empty($scopeGroup) ? 'ჯგუფის ისტორიაზე დაბრუნება' : 'დაბრუნება სიაში' ?></a>
            </div>
        </div>
         <!-- გადახდების ისტორია -->
        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-3">
                <h3 class="font-semibold text-slate-800">გადახდების ისტორია</h3>
                <?php if (!empty($readOnly)): ?><p class="mt-1 text-xs text-slate-500">გადახდის ჩანაწერი მოსწავლეზეა მიბმული და ჯგუფებს შორის ცალკე არ ნაწილდება.</p><?php endif; ?>
            </div>
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-5 py-3">პერიოდი (თვე)</th>
                        <th class="px-5 py-3">თარიღი</th>
                        <th class="px-5 py-3 text-right">თანხა</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($paymentHistory)): ?>
                        <tr><td colspan="3" class="px-5 py-6 text-center text-slate-400 italic">ინფორმაცია არ მოიძებნა</td></tr>
                    <?php else: ?>
                        <?php foreach ($paymentHistory as $pay): ?>
                            <tr>
                                <td class="px-5 py-3 font-medium"><?= e($pay['payment_month']) ?></td>
                                <td class="px-5 py-3 text-slate-600"><?= date('d.m.Y', strtotime($pay['payment_date'])) ?></td>
                                <td class="px-5 py-3 text-right font-bold text-emerald-600"><?= number_format($pay['amount'], 2) ?> ₾</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- დასწრების ისტორია -->
    </div>

    <div class="lg:col-span-2 space-y-6">
        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-3"><h3 class="font-semibold text-slate-800">კურსებისა და ფასების ისტორია</h3></div>
            <div class="divide-y divide-slate-100">
                <?php if (empty($enrollmentHistory)): ?><p class="px-5 py-6 text-sm text-slate-400">ცვლილებების ისტორია ჯერ არ არის</p><?php endif; ?>
                <?php foreach ($enrollmentHistory as $change): ?>
                    <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm">
                        <div><strong><?= e($change['group_name']) ?></strong> · <?= $change['action'] === 'price_changed' ? 'ფასი შეიცვალა' : ($change['action'] === 'added' ? 'კურსი დაემატა' : 'კურსი მოიხსნა') ?></div>
                        <div class="text-slate-600">
                            <?php if ($change['old_price'] !== null): ?><?= number_format((float)$change['old_price'], 2) ?> ₾ → <?php endif; ?>
                            <?= $change['new_price'] !== null ? number_format((float)$change['new_price'], 2) . ' ₾' : '—' ?> · <?= date('d.m.Y H:i', strtotime($change['changed_at'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
       
        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-3">
                <h3 class="font-semibold text-slate-800">დასწრების ისტორია</h3>
            </div>
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-5 py-3">თარიღი</th>
                        <th class="px-5 py-3">ჯგუფი</th>
                        <th class="px-5 py-3">მასწავლებელი</th>
                        <th class="px-5 py-3 text-right">სტატუსი</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($history)): ?>
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-400 italic">ამ თვეში ჩანაწერები არ მოიძებნა</td></tr>
                    <?php else: ?>
                        <?php foreach ($history as $row): ?>
                            <tr>
                                <td class="px-5 py-3 font-medium"><?= date('d.m.Y', strtotime($row['lesson_date'])) ?></td>
                                <td class="px-5 py-3 text-slate-600"><?= e($row['group_name']) ?></td>
                                <td class="px-5 py-3 text-slate-600"><?= e($row['teacher_name'] ?? 'არ არის') ?></td>
                                <td class="px-5 py-3 text-right">
                                    <?php if ($row['is_present']): ?>
                                        <span class="inline-flex items-center rounded-md bg-green-50 px-2 py-1 text-xs font-semibold text-green-700 ring-1 ring-inset ring-green-600/20">იყო</span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center rounded-md bg-red-50 px-2 py-1 text-xs font-semibold text-red-700 ring-1 ring-inset ring-red-600/20">არ იყო</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
