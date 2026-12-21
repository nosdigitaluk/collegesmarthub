<?php $title = 'შესვლა'; ?>
<div class="grid min-h-screen place-items-center bg-slate-950 px-4 py-12">
    <div class="w-full max-w-md rounded-lg bg-white p-8 shadow-2xl shadow-slate-950/30">
        <div class="mb-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-teal-600">Smart Hub Education Center</p>
            <h1 class="mt-2 text-2xl font-bold text-slate-950">სისტემაში შესვლა</h1>
            <p class="mt-2 text-sm text-slate-500">გამოიყენეთ ადმინისტრატორის ან მასწავლებლის ანგარიში.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="mb-5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= app_url('auth/login') ?>" class="space-y-5">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">მეილი</label>
                <input name="email" type="email" required class="w-full rounded-md border border-slate-300 px-3 py-2.5 text-slate-900 outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">პაროლი</label>
                <input name="password" type="password" required class="w-full rounded-md border border-slate-300 px-3 py-2.5 text-slate-900 outline-none focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
            </div>
            <button class="w-full rounded-md bg-teal-600 px-4 py-2.5 font-semibold text-white hover:bg-teal-700">შესვლა</button>
        </form>
    </div>
    <footer class="text-white">დამზადებულია mnostech.com</footer>
</div>
