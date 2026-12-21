<?php $title = 'მასწავლებლები'; ?>
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold">მასწავლებლები</h1>
        <p class="mt-1 text-sm text-slate-500">მასწავლებლის შექმნისას ავტომატურად იქმნება მისი user ანგარიში.</p>
    </div>
    <a href="<?= app_url('teacher/create') ?>" class="rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700">დამატება</a>
</div>

<div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-slate-500">
        <tr>
            <th class="px-5 py-3">სახელი</th>
            <th class="px-5 py-3">საგანი</th>
            <th class="px-5 py-3">მეილი</th>
            <th class="px-5 py-3">პაროლი</th>
            <th class="px-5 py-3"></th>
            <th class="px-5 py-3"></th>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
        <?php foreach ($teachers as $teacher): ?>
            <tr>
                <td class="px-5 py-3 font-medium"><?= e($teacher['name']) ?></td>
                <td class="px-5 py-3"><?= e($teacher['subject']) ?></td>
                <td class="px-5 py-3"><?= e($teacher['email'] ?? '') ?></td> 
                <td class="px-5 py-3 text-xs text-slate-400 font-mono break-all">
                    <button type="button" 
                            data-password="<?= e($teacher['password'] ?? '') ?>"
                            onclick="this.innerText = this.getAttribute('data-password') || 'არ არის შენახული'; this.className = 'text-slate-900 font-mono text-xs'"
                            class="text-teal-600 hover:underline font-sans text-sm font-medium transition-all">
                        დამანახე
                    </button>
                </td>
                <td class="px-5 py-3"></td>
                <td class="px-5 py-3 text-right">
                    <a class="font-medium text-teal-700" href="<?= app_url('teacher/edit/' . $teacher['id']) ?>">რედაქტირება</a>
                    <a class="ml-4 font-medium text-red-600" href="<?= app_url('teacher/delete/' . $teacher['id']) ?>" onclick="return confirm('წავშალოთ ჩანაწერი?')">წაშლა</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
