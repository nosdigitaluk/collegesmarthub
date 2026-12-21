<?php 
$title = 'ჯგუფის ისტორია - ' . e($group['group_name']); 
?>
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold"><?= e($group['group_name']) ?></h1>
        <p class="mt-1 text-sm text-slate-500">ჯგუფის დასწრებისა და მოსწავლეების გადახდების ისტორია თვეების მიხედვით.</p>
    </div>
    <form method="get" action="<?= app_url('group/history/' . $group['id']) ?>" class="flex gap-2">
        <input type="month" name="month" value="<?= e($month) ?>" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white">გაფილტვრა</button>
    </form>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-1">
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-800 mb-4">ჯგუფის დეტალები</h3>
            <div class="space-y-3 text-sm">
                <p><span class="text-slate-500">მასწავლებელი:</span> <br> <span class="font-medium"><?= e($group['teacher_name'] ?? 'არ არის') ?></span></p>
                <p><span class="text-slate-500">საგანი:</span> <br> <span class="font-medium"><?= e($group['subject'] ?? 'არ არის') ?></span></p>
            </div>

            <div class="mt-6">
                <a href="<?= app_url('group') ?>" class="text-sm font-medium text-teal-700 hover:underline">← დაბრუნება სიაში</a>
            </div>
        </div>
    </div>

    <div class="lg:col-span-2">
        <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-5 py-3">თარიღი</th>
                        <th class="px-5 py-3">სტუდენტი</th>
                        <th class="px-5 py-3 text-right">სტატუსი</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($history)): ?>
                        <tr><td colspan="3" class="px-5 py-10 text-center text-slate-400 italic">ამ თვეში ჩანაწერები არ მოიძებნა</td></tr>
                    <?php else: ?>
                        <?php 
                        $lastDate = null;
                        foreach ($history as $row): 
                            if ($lastDate !== $row['lesson_date']):
                                $lastDate = $row['lesson_date'];
                        ?>
                            <tr class="bg-slate-50">
                                <td colspan="3" class="px-5 py-2.5 font-bold text-teal-900 border-l-4 border-teal-500">
                                    📅 <?= date('d.m.Y', strtotime($lastDate)) ?> - გაკვეთილის დღე
                                </td>
                            </tr>
                        <?php endif; ?>
                            <tr>
                                <td class="px-5 py-3 text-slate-400 text-xs italic">სტუდენტი:</td>
                                <td class="px-5 py-3 text-slate-700">
                                    <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?><a href="<?= app_url('student/history/' . $row['student_id']) ?>" class="hover:text-teal-700 hover:underline"><?php elseif (($_SESSION['user_role'] ?? '') === 'teacher'): ?><a href="<?= app_url('student/history/' . $row['student_id'] . '?group_id=' . $group['id']) ?>" class="hover:text-teal-700 hover:underline"><?php endif; ?>
                                        <?= e($row['full_name']) ?>
                                    <?php if (in_array($_SESSION['user_role'] ?? '', ['admin', 'teacher'], true)): ?></a><?php endif; ?>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <?php if ($row['is_present']): ?>
                                        <span class="inline-flex items-center rounded-md bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700 ring-1 ring-inset ring-green-600/20">დასწრება</span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center rounded-md bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 ring-1 ring-inset ring-red-600/20">გაცდენა</span>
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

<section class="mt-6 overflow-hidden rounded-lg border border-slate-200 bg-white">
    <div class="border-b border-slate-200 bg-slate-50 px-5 py-3">
        <h2 class="font-semibold text-slate-800">მოსწავლეების თვიური გადახდები</h2>
        <p class="mt-1 text-xs text-slate-500">გადახდის ჩანაწერი მოსწავლეზეა მიბმული და ასახავს მის საერთო თვიურ გადახდას.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">მოსწავლე</th><th class="px-5 py-3">თანხა</th><th class="px-5 py-3">გადახდის თარიღი</th><th class="px-5 py-3">სტატუსი</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($paymentHistory)): ?><tr><td colspan="4" class="px-5 py-6 text-center text-slate-400">ამ თვეში მოსწავლეები ან გადახდის ჩანაწერები არ მოიძებნა</td></tr><?php endif; ?>
                <?php foreach ($paymentHistory as $payment): ?>
                    <tr>
                        <td class="px-5 py-3 font-medium"><?= e($payment['full_name']) ?></td>
                        <td class="px-5 py-3"><?= $payment['amount'] !== null ? number_format((float)$payment['amount'], 2) . ' ₾' : '—' ?></td>
                        <td class="px-5 py-3"><?= $payment['payment_date'] ? date('d.m.Y', strtotime($payment['payment_date'])) : '—' ?></td>
                        <td class="px-5 py-3"><?php if ($payment['amount'] !== null): ?><span class="text-emerald-700">გადახდილია</span><?php else: ?><span class="text-amber-700">გადახდის ჩანაწერი არ არის</span><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
