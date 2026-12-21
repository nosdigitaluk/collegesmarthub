<?php
$isEdit = !empty($student);
$title = $isEdit ? 'სტუდენტის რედაქტირება' : 'სტუდენტის რეგისტრაცია';
?>
<div class="mx-auto max-w-3xl">
    <div class="mb-6">
        <h1 class="text-2xl font-bold"><?= e($title) ?></h1>
        <p class="mt-1 text-sm text-slate-500">პირადი ნომერი უნდა შეიცავდეს მინიმუმ 5 ციფრს და იყოს უნიკალური.</p>
    </div>
    <?php if (!empty($error)): ?>
        <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700 border border-red-200">
            <?= e($error) ?>
        </div>
    <?php endif; ?>
    <form method="post" class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">პირადი ნომერი</label>
                <input name="personal_id" type="text" inputmode="numeric" required minlength="5" pattern="[0-9]+" title="შეიყვანეთ მინიმუმ 5 ციფრი" value="<?= e($student['personal_id'] ?? '') ?>" class="w-full rounded-md border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">სახელი და გვარი</label>
                <input name="full_name" required value="<?= e($student['full_name'] ?? '') ?>" class="w-full rounded-md border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">ტელეფონი</label>
                <input name="phone" required value="<?= e($student['phone'] ?? '') ?>" class="w-full rounded-md border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">მეილი</label>
                <input name="email" type="email" value="<?= e($student['email'] ?? '') ?>" class="w-full rounded-md border border-slate-300 px-3 py-2">
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium">კურსები და გაკვეთილის ფასი</label>
                <div class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                    <div class="border-b border-slate-200 bg-white p-3">
                        <input id="group-search" type="search" autocomplete="off" placeholder="მოძებნეთ ჯგუფის ან მასწავლებლის სახელით..." class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-teal-500 focus:ring-2 focus:ring-teal-100">
                        <div class="mt-2 flex justify-between text-xs text-slate-500"><span id="group-results"><?= count($groups) ?> ჯგუფი</span><span id="group-selected-count" class="font-medium text-teal-700">0 არჩეული</span></div>
                    </div>
                    <div id="group-options" class="max-h-72 space-y-2 overflow-y-auto p-3">
                    <?php foreach ($groups as $groupIndex => $group): $groupId = (int)$group['id']; $selectedPrice = $studentGroups[$groupId] ?? null; ?>
                        <label data-group-option data-search="<?= e(mb_strtolower($group['group_name'] . ' ' . ($group['teacher_name'] ?? ''), 'UTF-8')) ?>" class="flex cursor-pointer items-center gap-3 rounded-md border border-slate-200 bg-white p-3 text-sm transition hover:border-teal-300 hover:bg-teal-50/40">
                            <input type="checkbox" name="group_ids[]" value="<?= $groupId ?>" <?= $selectedPrice !== null ? 'checked' : '' ?>>
                            <span class="min-w-0 flex-1"><span class="block font-medium text-slate-800"><?= e($group['group_name']) ?></span><span class="mt-0.5 block text-xs text-slate-500">მასწავლებელი: <?= e($group['teacher_name'] ?? 'არ არის მითითებული') ?></span></span>
                            <span class="flex shrink-0 items-center gap-2 text-xs text-slate-500"><input aria-label="<?= e($group['group_name']) ?> გაკვეთილის ფასი" name="lesson_price[<?= $groupId ?>]" type="number" step="0.01" min="0" value="<?= e((string)($selectedPrice ?? 0)) ?>" class="w-24 rounded-md border border-slate-300 px-2 py-1.5 text-sm text-slate-800 focus:border-teal-500 focus:outline-none">₾ / გაკვეთილი</span>
                        </label>
                    <?php endforeach; ?>
                        <p id="group-no-results" class="hidden rounded-md border border-dashed border-slate-300 p-5 text-center text-sm text-slate-500">შესაბამისი ჯგუფი ვერ მოიძებნა.</p>
                    </div>
                </div>
            </div>
            <?php if ($isEdit): ?>
                <div>
                    <label class="mb-1 block text-sm font-medium">სტატუსი</label>
                    <select name="status" class="w-full rounded-md border border-slate-300 px-3 py-2">
                        <option value="active" <?= ($student['status'] ?? '') === 'active' ? 'selected' : '' ?>>active</option>
                        <option value="inactive" <?= ($student['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>inactive</option>
                    </select>
                </div>
            <?php endif; ?>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <a href="<?= app_url('student') ?>" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold">უკან</a>
            <button class="rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white">შენახვა</button>
        </div>
    </form>
</div>
<script>
document.querySelectorAll('input[name="group_ids[]"]').forEach((checkbox) => {
    checkbox.addEventListener('change', () => {
        const noneSelected = !document.querySelector('input[name="group_ids[]"]:checked');
        document.querySelectorAll('input[name="group_ids[]"]').forEach((item) => {
            item.setCustomValidity(noneSelected ? 'აირჩიეთ მინიმუმ ერთი კურსი.' : '');
        });
    });
});
const groupOptions = [...document.querySelectorAll('[data-group-option]')];
const groupSearch = document.getElementById('group-search');
const normalizeSearch = (value) => value.toLocaleLowerCase('ka').trim();
function refreshGroupOptions() {
    const query = normalizeSearch(groupSearch.value);
    let visible = 0;
    let selected = 0;
    groupOptions.forEach((option) => {
        const checkbox = option.querySelector('input[type="checkbox"]');
        option.hidden = !normalizeSearch(option.dataset.search).includes(query) && !checkbox.checked;
        option.classList.toggle('hidden', option.hidden);
        if (!option.hidden) visible++;
        if (checkbox.checked) selected++;
    });
    document.getElementById('group-results').textContent = `${visible} ჯგუფი`;
    document.getElementById('group-selected-count').textContent = `${selected} არჩეული`;
    document.getElementById('group-no-results').classList.toggle('hidden', visible > 0);
}
groupSearch?.addEventListener('input', refreshGroupOptions);
document.querySelectorAll('input[name="group_ids[]"]').forEach((checkbox) => checkbox.addEventListener('change', refreshGroupOptions));
refreshGroupOptions();
document.querySelector('form')?.addEventListener('submit', (event) => {
    const boxes = [...document.querySelectorAll('input[name="group_ids[]"]')];
    if (!boxes.some((checkbox) => checkbox.checked)) {
        boxes.forEach((checkbox) => checkbox.setCustomValidity('აირჩიეთ მინიმუმ ერთი კურსი.'));
        boxes[0]?.reportValidity();
        event.preventDefault();
    }
});
</script>
