<?php $title = 'ჯგუფები'; ?>
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold">ჯგუფები</h1>
        <p class="mt-1 text-sm text-slate-500">ჯგუფი მიბმულია კონკრეტულ მასწავლებელზე.</p>
    </div>
    <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
        <a href="<?= app_url('group/create') ?>" class="rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">დამატება</a>
    <?php endif; ?>
</div>

<div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-500">
        <tr>
            <th class="px-5 py-3">ჯგუფი</th>
            <th class="px-5 py-3">მოსწავლეები</th>
            <th class="px-5 py-3">მასწავლებელი</th>
            <th class="px-5 py-3">საგანი</th>
            <th class="px-5 py-3">ლიმიტი</th>
            <?php if (in_array($_SESSION['user_role'] ?? '', ['admin', 'teacher'], true)): ?><th class="px-5 py-3">ისტორია</th><?php endif; ?>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
        <?php foreach ($groups as $group): ?>
            <tr>
                <td class="px-5 py-3 font-medium"><?= e($group['group_name']) ?></td>
                <td class="px-5 py-3">
                    <div class="flex flex-wrap gap-1">
                        <?php 
                        $groupStudents = isset($studentsMap) ? ($studentsMap[$group['id']] ?? []) : [];
                        if (empty($groupStudents)): ?>
                            <span class="text-slate-400 italic">ცარიელია</span>
                        <?php else: ?>
                            <?php foreach ($groupStudents as $student): ?>
                                <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?><a href="<?= app_url('student/history/' . $student['id']) ?>" class="inline-flex items-center rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600 hover:bg-slate-200"><?php elseif (($_SESSION['user_role'] ?? '') === 'teacher'): ?><a href="<?= app_url('student/history/' . $student['id'] . '?group_id=' . $group['id']) ?>" class="inline-flex items-center rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600 hover:bg-slate-200"><?php else: ?><span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600"><?php endif; ?>
                                    <?= e($student['full_name']) ?>
                                <?php if (in_array($_SESSION['user_role'] ?? '', ['admin', 'teacher'], true)): ?></a><?php else: ?></span><?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </td>
                <td class="px-5 py-3"><?= e($group['teacher_name'] ?? '') ?></td>
                <td class="px-5 py-3"><?= e($group['subject'] ?? '') ?></td>
                <td class="px-5 py-3"><?= (int)($group['session_limit'] ?? 8) ?> სესია</td>
                <?php if (in_array($_SESSION['user_role'] ?? '', ['admin', 'teacher'], true)): ?><td class="px-5 py-3 text-right">
                    <a class="font-medium text-blue-600" href="<?= app_url('group/history/' . $group['id']) ?>">ისტორია</a>
                    <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                        <a class="ml-4 font-medium text-teal-700" href="<?= app_url('group/edit/' . $group['id']) ?>">რედაქტირება</a>
                        <a class="ml-4 font-medium text-red-600" href="<?= app_url('group/delete/' . $group['id']) ?>" onclick="return confirm('წავშალოთ ჩანაწერი?')">წაშლა</a>
                    <?php endif; ?>
                </td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
