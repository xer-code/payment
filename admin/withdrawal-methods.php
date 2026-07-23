<?php
require_once '../includes/admin_auth_check.php';
$page_title = "Withdrawal Methods | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';


$methods = $pdo->query("SELECT * FROM withdrawal_methods ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="flex min-h-screen bg-[#070A11]">
    <?php include '../includes/admin-sidebar.php'; ?>
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen bg-[#070A11]">
        <?php include '../includes/admin-header.php'; ?>

        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in">

            <!-- Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white flex items-center gap-2">
                        <i class="fa-solid fa-money-bill-transfer text-brand-emerald"></i> Withdrawal Methods
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">Manage and configure manual withdrawal methods for user cashouts.</p>
                </div>
                <button id="btn-add-method" class="flex items-center gap-2 bg-brand-emerald hover:bg-emerald-600 text-white px-4 py-2 rounded-xl text-xs font-semibold transition shadow">
                    <i class="fa-solid fa-plus"></i> Add New Method
                </button>
            </div>

            <!-- Methods List -->
            <?php if (empty($methods)): ?>
            <div class="bg-[#0E1626] border border-dashed border-slate-800 rounded-3xl p-20 text-center">
                <i class="fa-solid fa-building-columns text-4xl text-slate-700 mb-3 block"></i>
                <p class="text-sm text-slate-500 font-semibold">No withdrawal methods configured yet</p>
                <p class="text-xs text-slate-600 mt-1">Click <strong>Add New Method</strong> above to get started.</p>
            </div>
            <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="methods-grid">
                <?php foreach ($methods as $wm):
                    $active = $wm['status'] === 'Active';
                    $fields = json_decode($wm['form_fields'] ?? '[]', true) ?? [];
                ?>
                <div class="bg-[#0E1626] border border-slate-900 rounded-2xl p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-4">
                            <?php if ($wm['logo'] && file_exists('../' . $wm['logo'])): ?>
                                <img src="../<?php echo $wm['logo']; ?>" class="w-12 h-12 rounded-xl object-contain bg-white/5 p-1" alt="">
                            <?php else: ?>
                                <span class="w-12 h-12 rounded-xl bg-brand-emerald/10 text-brand-emerald flex items-center justify-center text-xl font-bold">
                                    <i class="fa-solid fa-wallet"></i>
                                </span>
                            <?php endif; ?>
                            <div>
                                <p class="font-bold text-white"><?php echo htmlspecialchars($wm['name']); ?></p>
                                <p class="text-[10px] text-slate-500 mt-0.5">Currency: <span class="font-mono text-slate-350"><?php echo htmlspecialchars($wm['currency']); ?></span> · Rate: <span class="font-mono text-slate-350"><?php echo number_format($wm['rate'], 4); ?></span></p>
                            </div>
                        </div>
                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full <?php echo $active ? 'bg-emerald-500/10 text-brand-emerald' : 'bg-slate-800 text-slate-500'; ?>"><?php echo $wm['status']; ?></span>
                    </div>

                    <div class="bg-[#070A11] rounded-xl p-3 grid grid-cols-2 gap-2 text-[10px] text-slate-400">
                        <div>
                            <span class="text-slate-600 block">Limits</span>
                            <span class="font-bold font-mono text-white"><?php echo number_format($wm['min_limit'], 2); ?> – <?php echo number_format($wm['max_limit'], 2); ?> <?php echo $wm['currency']; ?></span>
                        </div>
                        <div>
                            <span class="text-slate-600 block">Charges</span>
                            <span class="font-bold font-mono text-red-450"><?php echo number_format($wm['fixed_charge'], 2); ?> <?php echo $wm['currency']; ?> + <?php echo number_format($wm['percent_charge'], 2); ?>%</span>
                        </div>
                        <div class="col-span-2 pt-2 border-t border-slate-900/50">
                            <span class="text-slate-600 block">Requirements</span>
                            <span class="text-[9px]"><?php echo count($fields); ?> dynamic form input fields</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 pt-2 border-t border-slate-900/60">
                        <button class="btn-edit-method flex-1 text-[10px] font-semibold bg-[#070A11] border border-slate-800 text-slate-300 hover:text-white px-3 py-1.5 rounded-lg transition"
                            data-id="<?php echo $wm['id']; ?>">
                            <i class="fa-solid fa-pen-to-square mr-1"></i> Edit Details
                        </button>
                        <button class="btn-toggle-method text-[10px] font-semibold px-3 py-1.5 rounded-lg transition <?php echo $active ? 'bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white' : 'bg-emerald-500/10 text-brand-emerald hover:bg-brand-emerald hover:text-white'; ?>"
                            data-id="<?php echo $wm['id']; ?>" data-current="<?php echo $wm['status']; ?>">
                            <?php echo $active ? 'Disable' : 'Enable'; ?>
                        </button>
                        <button class="btn-delete-method text-[10px] font-semibold bg-red-500/10 text-red-450 hover:bg-red-500 hover:text-white px-3 py-1.5 rounded-lg transition"
                            data-id="<?php echo $wm['id']; ?>" data-name="<?php echo htmlspecialchars($wm['name']); ?>">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<?php
// Build JS-safe methods array
$methods_js = json_encode(array_map(function($wm) {
    return [
        'id'             => $wm['id'],
        'name'           => $wm['name'],
        'currency'       => $wm['currency'],
        'rate'           => $wm['rate'],
        'min_limit'      => $wm['min_limit'],
        'max_limit'      => $wm['max_limit'],
        'fixed_charge'   => $wm['fixed_charge'],
        'percent_charge' => $wm['percent_charge'],
        'instructions'   => $wm['instructions'] ?? '',
        'form_fields'    => $wm['form_fields']  ?? '[]',
        'status'         => $wm['status'],
        'logo'           => $wm['logo']         ?? '',
    ];
}, $methods), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>

<!-- ════════════════════════════════
     MODAL: Add / Edit Withdrawal Method
     ════════════════════════════════ -->
<div id="modal-method" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-xl shadow-2xl flex flex-col max-h-[92vh]">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-900 flex-shrink-0 sticky top-0 bg-[#0E1626]">
            <h3 id="modal-title" class="font-bold text-white text-sm flex items-center gap-2">
                <i class="fa-solid fa-wallet text-brand-emerald"></i> Add Withdrawal Method
            </h3>
            <button id="close-modal" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form id="form-method" enctype="multipart/form-data" class="overflow-y-auto p-6 space-y-4 flex-grow">
            <input type="hidden" name="action" value="save_method">
            <input type="hidden" name="id" id="method-id" value="">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold font-display">Method Name *</label>
                    <input type="text" name="name" id="method-name" required class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald" placeholder="e.g. Bank Wire Transfer">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold font-display">Currency *</label>
                    <input type="text" name="currency" id="method-currency" required class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono uppercase" placeholder="e.g. USD">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold font-display">Exchange Rate (vs site currency) *</label>
                    <input type="number" step="0.000001" name="rate" id="method-rate" required value="1" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono" placeholder="1.000000">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold font-display">Status</label>
                    <select name="status" id="method-status" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold font-display font-mono">Min Limit *</label>
                    <input type="number" step="0.01" name="min_limit" id="method-min" required value="10" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold font-display font-mono">Max Limit *</label>
                    <input type="number" step="0.01" name="max_limit" id="method-max" required value="10000" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold font-display font-mono">Fixed Charge *</label>
                    <input type="number" step="0.01" name="fixed_charge" id="method-fixed" required value="0" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold font-display font-mono">% Charge *</label>
                    <input type="number" step="0.01" name="percent_charge" id="method-pct" required value="0" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono">
                </div>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold font-display">Logo Upload</label>
                <input type="file" name="logo" id="logo-input" accept="image/*" class="w-full bg-[#070A11] border border-slate-800 text-slate-400 rounded-lg px-3 py-1.5 text-xs focus:outline-none">
                <div id="logo-preview-wrap" class="hidden mt-2">
                    <p class="text-[10px] text-slate-500 mb-1">Current Logo</p>
                    <img id="logo-preview-img" src="" alt="" class="h-10 rounded-lg bg-white/5 p-1 object-contain">
                </div>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold font-display">Withdrawal Instructions (shown to user)</label>
                <textarea name="instructions" id="method-instructions" rows="4" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald resize-y" placeholder="Describe instructions such as expected processing time, required verification details..."></textarea>
            </div>

            <!-- Dynamic Form Builder -->
            <div>
                <div class="flex items-center justify-between border-t border-slate-900 pt-4 mb-3">
                    <div>
                        <p class="text-xs font-semibold text-white">Dynamic User Input Form</p>
                        <p class="text-[10px] text-slate-550">Define custom fields that members must fill in when making a cashout request.</p>
                    </div>
                    <button type="button" id="add-form-field-btn" class="text-[10px] text-brand-emerald border border-brand-emerald/30 hover:bg-brand-emerald hover:text-white px-3 py-1.5 rounded-lg transition font-semibold">
                        <i class="fa-solid fa-plus mr-1"></i> Add Form Field
                    </button>
                </div>
                <div id="form-field-list" class="space-y-2"></div>
                <input type="hidden" name="form_fields" id="form-fields-json" value="[]">
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow transition mt-4">
                <i class="fa-solid fa-floppy-disk mr-1"></i> <span id="submit-label">Save Method</span>
            </button>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    const METHODS = <?php echo $methods_js ?? '[]'; ?>;

    // ── Open Add/Edit Modal ───────────────────────────────────────
    function openModal(id = null) {
        $('#form-method')[0].reset();
        $('#form-field-list').empty();
        $('#form-fields-json').val('[]');
        $('#logo-preview-wrap').addClass('hidden');

        if (id !== null) {
            const wm = METHODS.find(m => m.id == id);
            if (!wm) return;

            $('#modal-title').html('<i class="fa-solid fa-pen-to-square text-brand-emerald mr-1"></i> Edit Withdrawal Method');
            $('#submit-label').text('Update Method');
            $('#method-id').val(wm.id);
            $('#method-name').val(wm.name);
            $('#method-currency').val(wm.currency);
            $('#method-rate').val(wm.rate);
            $('#method-status').val(wm.status);
            $('#method-min').val(wm.min_limit);
            $('#method-max').val(wm.max_limit);
            $('#method-fixed').val(wm.fixed_charge);
            $('#method-pct').val(wm.percent_charge);
            $('#method-instructions').val(wm.instructions);

            if (wm.logo) {
                $('#logo-preview-img').attr('src', '../' + wm.logo);
                $('#logo-preview-wrap').removeClass('hidden');
            }

            let fields = [];
            try { fields = JSON.parse(wm.form_fields); } catch(e) { fields = []; }
            renderFormFields(fields);
        } else {
            $('#modal-title').html('<i class="fa-solid fa-wallet text-brand-emerald mr-1"></i> Add Withdrawal Method');
            $('#submit-label').text('Save Method');
            $('#method-id').val('');
            renderFormFields([]);
        }
        $('#modal-method').removeClass('hidden');
    }

    $('#btn-add-method').on('click', () => openModal());
    $(document).on('click', '.btn-edit-method', function() {
        openModal($(this).data('id'));
    });
    $('#close-modal').on('click', () => $('#modal-method').addClass('hidden'));
    $('#modal-method').on('click', function(e) { if($(e.target).is(this)) $(this).addClass('hidden'); });

    // ── Toggle Status ─────────────────────────────────────────────
    $(document).on('click', '.btn-toggle-method', function() {
        const id = $(this).data('id');
        const current = $(this).data('current');
        const $btn = $(this);
        $.post('save_withdrawal.php', { action: 'toggle_method', id, current }, function(res) {
            if (res.success) {
                window.showToast('Method Status Updated', res.message, res.new_status === 'Active' ? 'success' : 'warning');
                setTimeout(() => location.reload(), 1200);
            } else window.showToast('Error', res.message, 'error');
        }, 'json');
    });

    // ── Delete Method ─────────────────────────────────────────────
    $(document).on('click', '.btn-delete-method', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        if (!confirm(`Delete withdrawal method "${name}"? This cannot be undone.`)) return;
        $.post('save_withdrawal.php', { action: 'delete_method', id }, function(res) {
            if (res.success) {
                window.showToast('Deleted Successfully', res.message, 'success');
                setTimeout(() => location.reload(), 1200);
            } else window.showToast('Error', res.message, 'error');
        }, 'json');
    });

    // ── Form Field Builder ────────────────────────────────────────
    function renderFormFields(fields) {
        const $list = $('#form-field-list').empty();
        fields.forEach(f => appendFieldRow(f, $list));
        syncFormFieldsJson();
    }

    function appendFieldRow(f = {}, $container = null) {
        if (!$container) $container = $('#form-field-list');
        const uid = 'ff_' + Date.now() + '_' + Math.random().toString(36).substr(2,4);
        const types = ['text','textarea','number','email','file','select'];
        $container.append(`
            <div class="flex gap-2 items-center bg-[#070A11] border border-slate-900 rounded-xl px-3 py-2 ff-row" data-uid="${uid}">
                <i class="fa-solid fa-grip-lines text-slate-600 cursor-move flex-shrink-0 text-xs"></i>
                <input type="text" placeholder="Input Field Label (e.g. Account Number)" value="${f.label||''}" class="flex-1 bg-transparent text-white text-xs focus:outline-none ff-label" data-uid="${uid}">
                <select class="bg-[#0E1626] border border-slate-800 text-slate-350 rounded-lg px-2 py-1 text-[10px] ff-type" data-uid="${uid}">
                    ${types.map(t => `<option value="${t}" ${f.type===t?'selected':''}>${t.charAt(0).toUpperCase()+t.slice(1)}</option>`).join('')}
                </select>
                <label class="flex items-center gap-1 text-[10px] text-slate-400 cursor-pointer flex-shrink-0">
                    <input type="checkbox" class="ff-required" data-uid="${uid}" ${f.required?'checked':''}> Required
                </label>
                <button type="button" class="text-red-400 hover:text-red-300 flex-shrink-0 text-xs remove-ff-btn" data-uid="${uid}"><i class="fa-solid fa-xmark"></i></button>
            </div>
        `);
        syncFormFieldsJson();
    }

    $('#add-form-field-btn').on('click', () => appendFieldRow());

    $(document).on('input change', '.ff-label, .ff-type, .ff-required', syncFormFieldsJson);
    $(document).on('click', '.remove-ff-btn', function() {
        $(`[data-uid="${$(this).data('uid')}"].ff-row`).remove();
        syncFormFieldsJson();
    });

    function syncFormFieldsJson() {
        const fields = [];
        $('.ff-row').each(function() {
            const uid = $(this).data('uid');
            const labelVal = $(`.ff-label[data-uid="${uid}"]`).val() || '';
            if (labelVal.trim()) {
                fields.push({
                    label:    labelVal,
                    name:     labelVal.toLowerCase().replace(/\s+/g,'_').replace(/[^a-z0-9_]/g,''),
                    type:     $(`.ff-type[data-uid="${uid}"]`).val(),
                    required: $(`.ff-required[data-uid="${uid}"]`).is(':checked')
                });
            }
        });
        $('#form-fields-json').val(JSON.stringify(fields));
    }

    // ── Save Method Form Submit ───────────────────────────────────
    $('#form-method').on('submit', function(e) {
        e.preventDefault();
        syncFormFieldsJson();
        const fd = new FormData(this);
        const btn = $(this).find('button[type=submit]').prop('disabled', true).text('Saving…');
        $.ajax({
            url: 'save_withdrawal.php',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    window.showToast('Method Saved', res.message, 'success');
                    setTimeout(() => location.reload(), 1300);
                } else {
                    window.showToast('Error', res.message, 'error');
                }
                btn.prop('disabled', false).text($('#submit-label').text());
            },
            error: function() {
                window.showToast('Error', 'Communication with server failed.', 'error');
                btn.prop('disabled', false).text($('#submit-label').text());
            }
        });
    });

});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
