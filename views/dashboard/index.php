<?php $title = 'დეშბორდი'; ?>
<div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-slate-950">ადმინისტრატორის დეშბორდი</h1>
        <p class="mt-1 text-sm text-slate-500">ფინანსები, აქტიური სტუდენტები და საგნების ჭრილი.</p>
    </div>
    <form method="get" class="flex gap-2">
        <input type="month" name="month" value="<?= e($month) ?>" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white">ფილტრი</button>
    </form>
</div>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-lg border border-slate-200 bg-white p-5">
        <p class="text-sm text-slate-500">რეალური შემოსავალი</p>
        <p class="mt-2 text-2xl font-bold text-teal-700"><?= number_format($summary['actual'], 2) ?> ₾</p>
    </div>
    <div class="rounded-lg border border-slate-200 bg-white p-5">
        <p class="text-sm text-slate-500">გაკვეთილის ტარიფების ჯამი</p>
        <p class="mt-2 text-2xl font-bold text-slate-950"><?= number_format($summary['potential'], 2) ?> ₾</p>
    </div>
    <div class="rounded-lg border border-slate-200 bg-white p-5">
        <p class="text-sm text-slate-500">აქტიური სტუდენტები</p>
        <p class="mt-2 text-2xl font-bold text-slate-950"><?= (int) $summary['students'] ?></p>
    </div>
    <div class="rounded-lg border border-slate-200 bg-white p-5">
        <p class="text-sm text-slate-500">მასწავლებლები</p>
        <p class="mt-2 text-2xl font-bold text-slate-950"><?= (int) $summary['teachers'] ?></p>
    </div>
</div>

<div class="mt-8 grid gap-6 lg:grid-cols-2">
    <section class="rounded-lg border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold text-slate-950">სტატისტიკა მასწავლებლების მიხედვით</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500">
                <tr><th class="px-5 py-3">სახელი</th><th class="px-5 py-3">საგანი</th><th class="px-5 py-3">სტუდენტი</th><th class="px-5 py-3">თანხა</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($teacherStats as $row): ?>
                    <tr>
                        <td class="px-5 py-3 font-medium"><?= e($row['name']) ?></td>
                        <td class="px-5 py-3"><?= e($row['subject']) ?></td>
                        <td class="px-5 py-3"><?= (int) $row['student_count'] ?></td>
                        <td class="px-5 py-3"><?= number_format((float) $row['income'], 2) ?> ₾</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="rounded-lg border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold text-slate-950">სტატისტიკა საგნების მიხედვით</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500">
                <tr><th class="px-5 py-3">საგანი</th><th class="px-5 py-3">სტუდენტი</th><th class="px-5 py-3">შემოსავალი</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($subjectStats as $row): ?>
                    <tr>
                        <td class="px-5 py-3 font-medium"><?= e($row['subject']) ?></td>
                        <td class="px-5 py-3"><?= (int) $row['student_count'] ?></td>
                        <td class="px-5 py-3"><?= number_format((float) $row['income'], 2) ?> ₾</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>



            </table>

            

             

        </div>
          
    </section>
</div>

 <!-- გადახდის შეტყობინება დაწყება -->

                <div class="mt-8">
    <h2 class="mb-4 text-lg font-bold text-slate-800 flex items-center gap-2">
        <span class="flex h-3 w-3 rounded-full bg-red-500"></span>
        გადასახდელი სესიები (დროა გადახდის)
    </h2>
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-red-50 text-red-700">
                <tr>
                    <th class="px-5 py-3">სტუდენტი</th>
                    <th class="px-5 py-3">ჯგუფი</th>
                    <th class="px-5 py-3">მასწავლებელი</th>
                    <th class="px-5 py-3">გავლილი / ნაყიდი</th>
                    <th class="px-5 py-3 text-right">ქმედება</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($pendingPayments)): ?>
                    <tr><td colspan="5" class="px-5 py-6 text-center text-slate-400 italic">ამჟამად ყველა სტუდენტს აქვს აქტიური ბალანსი</td></tr>
                <?php else: ?>
                    <?php foreach ($pendingPayments as $row): ?>
                        <tr>
                            <td class="px-5 py-3 font-medium">
                                <a href="<?= app_url('student/history/' . (int)$row['id']) ?>" class="text-teal-700 hover:underline"><?= e($row['full_name']) ?></a>
                            </td>
                            <td class="px-5 py-3 text-slate-600"><?= e($row['group_name']) ?></td>
                            <td class="px-5 py-3 text-slate-600"><?= e($row['teacher_name']) ?></td>
                            <td class="px-5 py-3">
                                <span class="font-bold text-red-600"><?= $row['total_attended'] ?></span> 
                                <span class="text-slate-400">/ <?= $row['total_purchased'] ?></span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="<?= app_url('student/history/' . (int)$row['id']) ?>" class="mr-3 text-xs font-bold text-blue-600 hover:underline uppercase">ისტორია</a>
                                <a href="<?= app_url('student/payments?group_id=' . (int)($row['group_id'] ?? 0) . '&month=' . date('Y-m')) ?>" class="text-xs font-bold text-teal-600 hover:underline uppercase">გადახდა</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


                <!-- გადახდის შეტყობინება დამთავრება -->
