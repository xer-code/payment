<?php
require_once '../includes/admin_auth_check.php';
$page_title = "Payment Gateways | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';


$auto_gateways   = $pdo->query("SELECT * FROM payment_gateways WHERE type='automatic' ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);
$manual_gateways = $pdo->query("SELECT * FROM payment_gateways WHERE type='manual'    ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);

// Preset brand meta (icon, colour) per slug
$brand_meta = [
    'stripe'          => ['fa-brands fa-stripe',       '#635bff', 'Stripe'],
    'paypal'          => ['fa-brands fa-paypal',        '#003087', 'PayPal'],
    'razorpay'        => ['fa-solid fa-bolt',           '#3395ff', 'Razorpay'],
    'flutterwave'     => ['fa-solid fa-wave-square',    '#f5a623', 'Flutterwave'],
    'paystack'        => ['fa-solid fa-circle-nodes',   '#00c3f7', 'Paystack'],
    'coinbase_commerce'=>['fa-brands fa-bitcoin',       '#0052ff', 'Coinbase'],
    'coinpayments'    => ['fa-brands fa-bitcoin',       '#f7931a', 'CoinPayments'],
    'skrill'          => ['fa-solid fa-wallet',         '#862165', 'Skrill'],
    'neteller'        => ['fa-solid fa-wallet',         '#ea6d1a', 'Neteller'],
    'mollie'          => ['fa-solid fa-credit-card',    '#2f4fe7', 'Mollie'],
    'square'          => ['fa-brands fa-square-full',   '#3e4348', 'Square'],
    'braintree'       => ['fa-brands fa-paypal',        '#00a9e0', 'Braintree'],
    'twocheckout'     => ['fa-solid fa-2',              '#e65400', '2CO'],
    'adyen'           => ['fa-solid fa-a',              '#0abf53', 'Adyen'],
    'authorize_net'   => ['fa-solid fa-shield-halved',  '#3f6ab4', 'Authorize'],
    'amazon_pay'      => ['fa-brands fa-amazon',        '#ff9900', 'Amazon'],
    'wepay'           => ['fa-solid fa-piggy-bank',     '#0068b7', 'WePay'],
    'checkout_com'    => ['fa-solid fa-c',              '#0070e0', 'Checkout'],
    'worldpay'        => ['fa-solid fa-globe',          '#e60012', 'Worldpay'],
    'klarna'          => ['fa-solid fa-k',              '#ffa8cd', 'Klarna'],
    'paytm'           => ['fa-solid fa-p',              '#002970', 'Paytm'],
    'pagseguro'       => ['fa-solid fa-p',              '#009c3b', 'PagSeguro'],
    'dlocal'          => ['fa-solid fa-d',              '#00b4d8', 'dLocal'],
    'airwallex'       => ['fa-solid fa-a',              '#612dbe', 'Airwallex'],
    'paysafe'         => ['fa-solid fa-lock',           '#e4002b', 'Paysafe'],
    'ideal'           => ['fa-solid fa-id-card',        '#c70064', 'iDEAL'],
    'sofort'          => ['fa-solid fa-bolt',           '#ef6c00', 'SOFORT'],
    'sepa'            => ['fa-solid fa-university',     '#003399', 'SEPA'],
    'mercado_pago'    => ['fa-solid fa-shopping-cart',  '#009ee3', 'Mercado'],
    'alipay'          => ['fa-brands fa-alipay',        '#1677ff', 'AliPay'],
    'wechat_pay'      => ['fa-brands fa-weixin',        '#07c160', 'WeChat'],
    'grabpay'         => ['fa-solid fa-car',            '#00b14f', 'GrabPay'],
    'boleto'          => ['fa-solid fa-barcode',        '#336699', 'Boleto'],
    'bank_wire'       => ['fa-solid fa-university',     '#22c55e', 'Wire'],
    'check_deposit'   => ['fa-solid fa-file-invoice',   '#a78bfa', 'Check'],
];

function gw_icon(string $slug, array $meta): string {
    [$icon, $color, $abbr] = $meta;
    return "<span class=\"w-9 h-9 rounded-xl flex-shrink-0 flex items-center justify-center text-sm\" style=\"background:{$color}22\"><i class=\"{$icon}\" style=\"color:{$color}\"></i></span>";
}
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
                        <i class="fa-solid fa-credit-card text-brand-emerald"></i> Payment Gateways
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">Configure automatic integrations and manual payment channels.</p>
                </div>
                <button id="btn-add-manual" class="hidden flex items-center gap-2 bg-brand-emerald hover:bg-emerald-600 text-white px-4 py-2 rounded-xl text-xs font-semibold transition shadow">
                    <i class="fa-solid fa-plus"></i> Add Manual Gateway
                </button>
            </div>

            <!-- Tabs -->
            <div class="flex gap-1 bg-[#0E1626] border border-slate-900 rounded-xl p-1 w-fit">
                <button class="gw-tab active-gwtab px-5 py-1.5 rounded-lg text-xs font-semibold transition" data-tab="automatic">
                    <i class="fa-solid fa-bolt mr-1"></i> Automatic <span class="ml-1 opacity-60">(<?php echo count($auto_gateways); ?>)</span>
                </button>
                <button class="gw-tab px-5 py-1.5 rounded-lg text-xs font-semibold transition" data-tab="manual">
                    <i class="fa-solid fa-university mr-1"></i> Manual <span class="ml-1 opacity-60">(<?php echo count($manual_gateways); ?>)</span>
                </button>
            </div>

            <!-- ── AUTOMATIC TAB ── -->
            <div id="tab-automatic">
                <!-- Search -->
                <div class="mb-4">
                    <div class="relative w-full sm:w-72">
                        <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
                        <input type="text" id="gw-search" placeholder="Search gateways…" class="w-full bg-[#0E1626] border border-slate-800 text-white rounded-xl pl-8 pr-3 py-2 text-xs focus:outline-none focus:border-brand-emerald">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4" id="auto-gw-grid">
                    <?php foreach ($auto_gateways as $gw):
                        $meta   = $brand_meta[$gw['slug']] ?? ['fa-solid fa-credit-card', '#64748b', strtoupper(substr($gw['name'],0,2))];
                        $active = $gw['status'] === 'Active';
                        $creds  = json_decode($gw['credentials'] ?? '{}', true) ?? [];
                        $schema = json_decode($gw['credential_schema'] ?? '[]', true) ?? [];
                    ?>
                    <div class="gw-card bg-[#0E1626] border border-slate-900 hover:border-slate-700 rounded-2xl p-5 flex flex-col gap-3 transition" data-name="<?php echo strtolower($gw['name']); ?>">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <?php echo gw_icon($gw['slug'], $meta); ?>
                                <div>
                                    <p class="font-bold text-white text-sm leading-tight"><?php echo htmlspecialchars($gw['name']); ?></p>
                                    <p class="text-[9px] text-slate-500 mt-0.5"><?php echo count($schema); ?> credentials · <?php echo $pdo->query("SELECT COUNT(*) FROM gateway_currencies WHERE gateway_id={$gw['id']}")->fetchColumn(); ?> currencies</p>
                                </div>
                            </div>
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full <?php echo $active ? 'bg-emerald-500/10 text-brand-emerald' : 'bg-slate-800 text-slate-500'; ?>">
                                <?php echo $gw['status']; ?>
                            </span>
                        </div>

                        <div class="flex items-center gap-2 pt-1 border-t border-slate-900">
                            <button class="flex-1 btn-edit-auto-gw text-[10px] font-semibold bg-[#070A11] border border-slate-800 text-slate-300 hover:text-white hover:border-slate-600 py-1.5 rounded-lg transition"
                                data-id="<?php echo $gw['id']; ?>"
                                data-name="<?php echo htmlspecialchars($gw['name']); ?>"
                                data-status="<?php echo $gw['status']; ?>"
                                data-schema='<?php echo htmlspecialchars($gw['credential_schema'] ?? '[]'); ?>'
                                data-creds='<?php echo htmlspecialchars($gw['credentials'] ?? '{}'); ?>'
                                data-logo="<?php echo htmlspecialchars($gw['logo'] ?? ''); ?>">
                                <i class="fa-solid fa-sliders mr-1"></i> Configure
                            </button>
                            <button class="btn-toggle-gw text-[10px] font-semibold px-3 py-1.5 rounded-lg transition <?php echo $active ? 'bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white' : 'bg-emerald-500/10 text-brand-emerald hover:bg-brand-emerald hover:text-white'; ?>"
                                data-id="<?php echo $gw['id']; ?>" data-current="<?php echo $gw['status']; ?>">
                                <?php echo $active ? 'Disable' : 'Enable'; ?>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ── MANUAL TAB ── -->
            <div id="tab-manual" class="hidden">
                <?php if (empty($manual_gateways)): ?>
                <div class="bg-[#0E1626] border border-dashed border-slate-800 rounded-3xl p-20 text-center">
                    <i class="fa-solid fa-university text-4xl text-slate-700 mb-3 block"></i>
                    <p class="text-sm text-slate-500 font-semibold">No manual gateways yet</p>
                    <p class="text-xs text-slate-600 mt-1">Click <strong>Add Manual Gateway</strong> above to get started.</p>
                </div>
                <?php else: ?>
                <div class="space-y-4" id="manual-gw-list">
                    <?php foreach ($manual_gateways as $gw):
                        $meta   = $brand_meta[$gw['slug']] ?? ['fa-solid fa-university', '#64748b', strtoupper(substr($gw['name'],0,2))];
                        $active = $gw['status'] === 'Active';
                        $fields = json_decode($gw['form_fields'] ?? '[]', true) ?? [];
                    ?>
                    <div class="bg-[#0E1626] border border-slate-900 rounded-2xl p-5">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <?php
                                if ($gw['logo'] && file_exists('../' . $gw['logo'])) {
                                    echo "<img src=\"../{$gw['logo']}\" class=\"w-10 h-10 rounded-xl object-contain bg-white/5 p-1\" alt=\"\">";
                                } else {
                                    echo gw_icon($gw['slug'], $meta);
                                }
                                ?>
                                <div>
                                    <p class="font-bold text-white"><?php echo htmlspecialchars($gw['name']); ?></p>
                                    <p class="text-[10px] text-slate-500 mt-0.5"><?php echo count($fields); ?> form fields · Manual processing</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-[9px] font-bold px-2 py-0.5 rounded-full <?php echo $active ? 'bg-emerald-500/10 text-brand-emerald' : 'bg-slate-800 text-slate-500'; ?>"><?php echo $gw['status']; ?></span>
                                <button class="btn-edit-manual text-[10px] font-semibold bg-[#070A11] border border-slate-800 text-slate-300 hover:text-white px-3 py-1.5 rounded-lg transition"
                                    data-gw-id="<?php echo $gw['id']; ?>">
                                    <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                                </button>
                                <button class="btn-toggle-gw text-[10px] font-semibold px-3 py-1.5 rounded-lg transition <?php echo $active ? 'bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white' : 'bg-emerald-500/10 text-brand-emerald hover:bg-brand-emerald hover:text-white'; ?>"
                                    data-id="<?php echo $gw['id']; ?>" data-current="<?php echo $gw['status']; ?>">
                                    <?php echo $active ? 'Disable' : 'Enable'; ?>
                                </button>
                                <button class="btn-delete-manual text-[10px] font-semibold bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white px-3 py-1.5 rounded-lg transition"
                                    data-id="<?php echo $gw['id']; ?>" data-name="<?php echo htmlspecialchars($gw['name']); ?>">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <?php if (!empty($gw['instructions'])): ?>
                        <div class="mt-3 pt-3 border-t border-slate-900 text-[10px] text-slate-500 prose-invert line-clamp-2">
                            <?php echo strip_tags($gw['instructions']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>

<?php
// Build JS-safe gateway data array for edit modal
$manual_gateways_js = json_encode(array_map(function($gw) {
    return [
        'id'           => $gw['id'],
        'name'         => $gw['name'],
        'status'       => $gw['status'],
        'instructions' => $gw['instructions'] ?? '',
        'form_fields'  => $gw['form_fields']  ?? '[]',
        'logo'         => $gw['logo']         ?? '',
    ];
}, $manual_gateways), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>

<!-- ════════════════════════════════
     MODAL: Configure Automatic Gateway
════════════════════════════════ -->
<div id="modal-auto-gw" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-2xl shadow-2xl flex flex-col max-h-[90vh]">
        <!-- Header with tabs -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-900 flex-shrink-0">
            <h3 class="font-display font-bold text-white text-sm flex items-center gap-2">
                <i class="fa-solid fa-sliders text-brand-emerald"></i>
                <span id="auto-modal-title">Configure Gateway</span>
            </h3>
            <button id="close-auto-modal" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <!-- Sub-tabs -->
        <div class="flex gap-1 px-6 pt-4 flex-shrink-0">
            <button class="modal-sub-tab active-sub-tab px-4 py-1.5 rounded-lg text-xs font-semibold" data-sub="credentials">Credentials</button>
            <button class="modal-sub-tab px-4 py-1.5 rounded-lg text-xs font-semibold" data-sub="currencies">Currencies</button>
        </div>
        <!-- Credential sub-tab -->
        <div id="sub-credentials" class="overflow-y-auto p-6 space-y-4 flex-grow">
            <form id="form-auto-gw" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="save_gateway">
                <input type="hidden" name="id" id="auto-gw-id">

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Gateway Status</label>
                        <select name="status" id="auto-gw-status" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Gateway Logo</label>
                        <input type="file" name="logo" accept="image/*" class="w-full bg-[#070A11] border border-slate-800 text-slate-400 rounded-lg px-3 py-1.5 text-xs focus:outline-none">
                    </div>
                </div>
                <div id="logo-preview-wrap" class="hidden">
                    <p class="text-[10px] text-slate-500 mb-1">Current Logo</p>
                    <img id="logo-preview-img" src="" alt="" class="h-10 rounded-lg bg-white/5 p-1 object-contain">
                </div>

                <!-- Dynamic credential fields rendered by JS -->
                <div id="cred-fields-container" class="space-y-3"></div>

                <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow transition">
                    <i class="fa-solid fa-floppy-disk mr-1"></i> Save Gateway Configuration
                </button>
            </form>
        </div>
        <!-- Currencies sub-tab -->
        <div id="sub-currencies" class="hidden overflow-y-auto p-6 flex-grow">
            <div class="flex items-center justify-between mb-4">
                <p class="text-xs font-semibold text-white">Configured Currencies</p>
                <button id="btn-add-currency" class="text-[10px] font-semibold text-brand-emerald border border-brand-emerald/30 hover:bg-brand-emerald hover:text-white px-3 py-1.5 rounded-lg transition">
                    <i class="fa-solid fa-plus mr-1"></i> Add Currency
                </button>
            </div>
            <div id="currency-list" class="space-y-2">
                <p class="text-xs text-slate-500 text-center py-6" id="no-currencies-msg">No currencies configured yet.</p>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: Add / Edit Currency -->
<div id="modal-currency" class="fixed inset-0 z-[60] hidden bg-black/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-md shadow-2xl p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 id="currency-modal-title" class="font-bold text-white text-sm">Add Currency</h3>
            <button id="close-currency-modal" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form id="form-currency" class="space-y-3">
            <input type="hidden" name="action" value="save_currency">
            <input type="hidden" name="id" id="curr-id" value="">
            <input type="hidden" name="gateway_id" id="curr-gateway-id">
            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2">
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Currency Name *</label>
                    <input type="text" name="name" id="curr-name" required placeholder="e.g. Stripe USD" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Currency Code *</label>
                    <input type="text" name="currency_code" id="curr-code" required placeholder="USD" maxlength="10" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono uppercase">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Symbol</label>
                    <input type="text" name="symbol" id="curr-symbol" value="$" placeholder="$" maxlength="5" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Min Amount</label>
                    <input type="number" step="0.01" name="min_amount" id="curr-min" value="1" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Max Amount</label>
                    <input type="number" step="0.01" name="max_amount" id="curr-max" value="10000" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Fixed Charge</label>
                    <input type="number" step="0.0001" name="fixed_charge" id="curr-fixed" value="0" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">% Charge</label>
                    <input type="number" step="0.0001" name="percent_charge" id="curr-pct" value="0" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono">
                </div>
                <div class="col-span-2">
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Exchange Rate (vs site currency)</label>
                    <input type="number" step="0.000001" name="rate" id="curr-rate" value="1" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono">
                    <p class="text-[9px] text-slate-600 mt-1">Charge = Fixed Charge + (Amount × % Charge / 100)</p>
                </div>
            </div>
            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow transition mt-2">
                <i class="fa-solid fa-floppy-disk mr-1"></i> <span id="curr-submit-label">Add Currency</span>
            </button>
        </form>
    </div>
</div>

<!-- ════════════════════════════════
     MODAL: Add / Edit Manual Gateway
════════════════════════════════ -->
<div id="modal-manual-gw" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-[#0E1626] border border-slate-800 rounded-3xl w-full max-w-xl shadow-2xl flex flex-col max-h-[92vh]">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-900 flex-shrink-0 sticky top-0 bg-[#0E1626]">
            <h3 id="manual-modal-title" class="font-bold text-white text-sm flex items-center gap-2">
                <i class="fa-solid fa-university text-brand-emerald"></i> Add Manual Gateway
            </h3>
            <button id="close-manual-modal" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form id="form-manual-gw" enctype="multipart/form-data" class="overflow-y-auto p-6 space-y-4 flex-grow">
            <input type="hidden" name="action" value="save_manual_gateway">
            <input type="hidden" name="id" id="manual-gw-id" value="">

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Gateway Name *</label>
                    <input type="text" name="name" id="manual-gw-name" required class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald" placeholder="e.g. Bank Transfer">
                </div>
                <div>
                    <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Status</label>
                    <select name="status" id="manual-gw-status" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Logo Upload</label>
                <input type="file" name="logo" id="manual-logo-input" accept="image/*" class="w-full bg-[#070A11] border border-slate-800 text-slate-400 rounded-lg px-3 py-1.5 text-xs focus:outline-none">
                <div id="manual-logo-preview-wrap" class="hidden mt-2">
                    <p class="text-[10px] text-slate-500 mb-1">Current Logo</p>
                    <img id="manual-logo-preview-img" src="" alt="" class="h-10 rounded-lg bg-white/5 p-1 object-contain">
                </div>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Deposit Instructions (shown to user)</label>
                <textarea name="instructions" id="manual-gw-instructions" rows="5" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald resize-y" placeholder="Provide step-by-step payment instructions…"></textarea>
            </div>

            <!-- Dynamic Form Builder -->
            <div>
                <div class="flex items-center justify-between border-t border-slate-900 pt-4 mb-3">
                    <div>
                        <p class="text-xs font-semibold text-white">Dynamic Deposit Form</p>
                        <p class="text-[10px] text-slate-500">Define fields the user must fill when submitting this deposit.</p>
                    </div>
                    <button type="button" id="add-form-field-btn" class="text-[10px] text-brand-emerald border border-brand-emerald/30 hover:bg-brand-emerald hover:text-white px-3 py-1.5 rounded-lg transition font-semibold">
                        <i class="fa-solid fa-plus mr-1"></i> Add Field
                    </button>
                </div>
                <div id="form-field-list" class="space-y-2"></div>
                <input type="hidden" name="form_fields" id="form-fields-json" value="[]">
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow transition">
                <i class="fa-solid fa-floppy-disk mr-1"></i> <span id="manual-submit-label">Save Gateway</span>
            </button>
        </form>
    </div>
</div>

<style>
.active-gwtab { background:#10b981; color:#fff; }
.gw-tab:not(.active-gwtab) { color:#94a3b8; }
.gw-tab:not(.active-gwtab):hover { color:#fff; }
.active-sub-tab { background:#10b981; color:#fff; }
.modal-sub-tab:not(.active-sub-tab) { color:#94a3b8; }
.modal-sub-tab:not(.active-sub-tab):hover { color:#fff; }
</style>

<script>
let currentGatewayId = null;

$(document).ready(function() {

    // ── Tabs ─────────────────────────────────────────────────────
    $('.gw-tab').on('click', function() {
        const tab = $(this).data('tab');
        $('.gw-tab').removeClass('active-gwtab');
        $(this).addClass('active-gwtab');
        $('#tab-automatic, #tab-manual').addClass('hidden');
        $('#tab-' + tab).removeClass('hidden');
        if (tab === 'manual') $('#btn-add-manual').removeClass('hidden').addClass('flex');
        else $('#btn-add-manual').addClass('hidden').removeClass('flex');
    });

    // ── Gateway Search ───────────────────────────────────────────
    $('#gw-search').on('input', function() {
        const q = $(this).val().toLowerCase();
        $('.gw-card').each(function() {
            $(this).toggle($(this).data('name').includes(q));
        });
    });

    // ── Enable/Disable Toggle ─────────────────────────────────────
    $(document).on('click', '.btn-toggle-gw', function() {
        const id      = $(this).data('id');
        const current = $(this).data('current');
        const $btn    = $(this);
        $.post('save_deposit.php', { action: 'toggle_gateway', id, current }, function(res) {
            if (res.success) {
                window.showToast('Gateway Updated', res.message, res.new_status === 'Active' ? 'success' : 'warning');
                setTimeout(() => location.reload(), 1200);
            } else window.showToast('Error', res.message, 'error');
        }, 'json');
    });

    // ── Open Configure Modal (Automatic) ─────────────────────────
    $(document).on('click', '.btn-edit-auto-gw', function() {
        const id     = $(this).data('id');
        const name   = $(this).data('name');
        const status = $(this).data('status');
        const schema = JSON.parse($(this).data('schema') || '[]');
        const creds  = JSON.parse($(this).data('creds')  || '{}');
        const logo   = $(this).data('logo');

        currentGatewayId = id;
        $('#auto-gw-id').val(id);
        $('#auto-modal-title').text('Configure: ' + name);
        $('#auto-gw-status').val(status);
        $('#curr-gateway-id').val(id);

        // Logo preview
        if (logo) {
            $('#logo-preview-img').attr('src', '../' + logo);
            $('#logo-preview-wrap').removeClass('hidden');
        } else {
            $('#logo-preview-wrap').addClass('hidden');
        }

        // Build credential fields
        const $ctr = $('#cred-fields-container').empty();
        if (schema.length) {
            $ctr.append('<p class="text-[10px] text-slate-500 uppercase tracking-widest font-semibold border-t border-slate-900 pt-3">API Credentials</p>');
        }
        schema.forEach(field => {
            const val = creds[field.key] || '';
            const fieldType = field.type.startsWith('select:') ? 'select' : field.type;
            let input = '';
            if (fieldType === 'select') {
                const opts = field.type.replace('select:', '').split(',');
                input = `<select name="cred_${field.key}" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald">${opts.map(o => `<option value="${o}" ${val===o?'selected':''}>${o.charAt(0).toUpperCase()+o.slice(1)}</option>`).join('')}</select>`;
            } else {
                input = `<input type="${fieldType}" name="cred_${field.key}" value="${val}" class="w-full bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none focus:border-brand-emerald font-mono" placeholder="${field.label}">`;
            }
            $ctr.append(`<div><label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">${field.label}</label>${input}</div>`);
        });

        // Reset to credentials tab
        switchSubTab('credentials');
        loadCurrencies(id);
        $('#modal-auto-gw').removeClass('hidden');
    });

    $('#close-auto-modal').on('click', () => $('#modal-auto-gw').addClass('hidden'));
    $('#modal-auto-gw').on('click', function(e) { if($(e.target).is(this)) $(this).addClass('hidden'); });

    // ── Sub-tabs ─────────────────────────────────────────────────
    $('.modal-sub-tab').on('click', function() {
        switchSubTab($(this).data('sub'));
    });
    function switchSubTab(sub) {
        $('.modal-sub-tab').removeClass('active-sub-tab');
        $(`.modal-sub-tab[data-sub="${sub}"]`).addClass('active-sub-tab');
        $('#sub-credentials, #sub-currencies').addClass('hidden');
        $('#sub-' + sub).removeClass('hidden');
    }

    // ── Save Auto Gateway ─────────────────────────────────────────
    $('#form-auto-gw').on('submit', function(e) {
        e.preventDefault();
        const fd  = new FormData(this);
        const btn = $(this).find('button[type=submit]').prop('disabled', true).text('Saving…');
        $.ajax({ url:'save_deposit.php', type:'POST', data:fd, processData:false, contentType:false,
            success: function(res) {
                if (res.success) { window.showToast('Saved', res.message, 'success'); setTimeout(() => location.reload(), 1400); }
                else window.showToast('Error', res.message, 'error');
                btn.prop('disabled', false).text('Save Gateway Configuration');
            }, dataType:'json'
        });
    });

    // ── Load Currencies ───────────────────────────────────────────
    function loadCurrencies(gid) {
        $.get('save_deposit.php', { action: 'list_currencies', gateway_id: gid }, function(res) {
            const $list = $('#currency-list').empty();
            if (!res.currencies || !res.currencies.length) {
                $list.html('<p class="text-xs text-slate-500 text-center py-6" id="no-currencies-msg">No currencies configured yet.</p>');
                return;
            }
            res.currencies.forEach(c => {
                $list.append(`
                    <div class="flex items-center justify-between bg-[#070A11] border border-slate-900 rounded-xl px-4 py-2.5">
                        <div>
                            <p class="text-xs font-bold text-white">${c.name} <span class="text-slate-500 font-mono ml-1">${c.currency_code}</span></p>
                            <p class="text-[9px] text-slate-500 mt-0.5">Range: ${c.symbol}${parseFloat(c.min_amount).toFixed(2)} – ${c.symbol}${parseFloat(c.max_amount).toLocaleString()} · Fee: ${c.symbol}${parseFloat(c.fixed_charge).toFixed(2)} + ${parseFloat(c.percent_charge).toFixed(2)}% · Rate: ${parseFloat(c.rate).toFixed(4)}</p>
                        </div>
                        <div class="flex gap-2 flex-shrink-0">
                            <button class="btn-edit-curr text-[9px] font-semibold border border-slate-800 text-slate-400 hover:text-white px-2 py-1 rounded-lg transition" data-curr='${JSON.stringify(c)}'>Edit</button>
                            <button class="btn-del-curr text-[9px] font-semibold bg-red-500/10 text-red-400 hover:bg-red-500 hover:text-white px-2 py-1 rounded-lg transition" data-id="${c.id}"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    </div>
                `);
            });
        }, 'json');
    }

    // ── Add Currency ─────────────────────────────────────────────
    $('#btn-add-currency').on('click', function() {
        $('#currency-modal-title').text('Add Currency');
        $('#curr-submit-label').text('Add Currency');
        $('#form-currency')[0].reset();
        $('#curr-id').val('');
        $('#curr-gateway-id').val(currentGatewayId);
        $('#modal-currency').removeClass('hidden');
    });

    // ── Edit Currency ─────────────────────────────────────────────
    $(document).on('click', '.btn-edit-curr', function() {
        const c = JSON.parse($(this).data('curr'));
        $('#currency-modal-title').text('Edit Currency');
        $('#curr-submit-label').text('Update Currency');
        $('#curr-id').val(c.id);
        $('#curr-gateway-id').val(c.gateway_id);
        $('#curr-name').val(c.name);
        $('#curr-code').val(c.currency_code);
        $('#curr-symbol').val(c.symbol);
        $('#curr-min').val(c.min_amount);
        $('#curr-max').val(c.max_amount);
        $('#curr-fixed').val(c.fixed_charge);
        $('#curr-pct').val(c.percent_charge);
        $('#curr-rate').val(c.rate);
        $('#modal-currency').removeClass('hidden');
    });

    $('#close-currency-modal').on('click', () => $('#modal-currency').addClass('hidden'));

    // ── Delete Currency ───────────────────────────────────────────
    $(document).on('click', '.btn-del-curr', function() {
        const id = $(this).data('id');
        if (!confirm('Remove this currency?')) return;
        $.post('save_deposit.php', { action:'delete_currency', id }, function(res) {
            if (res.success) { window.showToast('Removed', res.message, 'success'); loadCurrencies(currentGatewayId); }
            else window.showToast('Error', res.message, 'error');
        }, 'json');
    });

    // ── Save Currency ─────────────────────────────────────────────
    $('#form-currency').on('submit', function(e) {
        e.preventDefault();
        const btn = $(this).find('button[type=submit]').prop('disabled', true).text('Saving…');
        $.post('save_deposit.php', $(this).serialize(), function(res) {
            if (res.success) {
                window.showToast('Currency Saved', res.message, 'success');
                $('#modal-currency').addClass('hidden');
                loadCurrencies(currentGatewayId);
            } else window.showToast('Error', res.message, 'error');
            btn.prop('disabled', false).text($('#curr-submit-label').text());
        }, 'json');
    });

    // ── Manual Gateway Modal ──────────────────────────────────────
    // Lookup table built from PHP — avoids HTML attribute encoding issues
    const MANUAL_GW_DATA = <?php echo $manual_gateways_js ?? '[]'; ?>;

    function openManualModal(gwId = null) {
        // Reset form fully first
        $('#form-manual-gw')[0].reset();
        $('#form-field-list').empty();
        $('#form-fields-json').val('[]');
        $('#manual-logo-preview-wrap').addClass('hidden');

        if (gwId !== null) {
            const gw = MANUAL_GW_DATA.find(g => g.id == gwId);
            if (!gw) return;

            $('#manual-modal-title').html('<i class="fa-solid fa-pen-to-square text-brand-emerald mr-1"></i> Edit Manual Gateway');
            $('#manual-submit-label').text('Update Gateway');
            $('#manual-gw-id').val(gw.id);
            $('#manual-gw-name').val(gw.name);
            $('#manual-gw-status').val(gw.status);
            $('#manual-gw-instructions').val(gw.instructions);

            // Logo preview
            if (gw.logo) {
                $('#manual-logo-preview-img').attr('src', '../' + gw.logo);
                $('#manual-logo-preview-wrap').removeClass('hidden');
            }

            // Parse and render form fields
            let fields = [];
            try { fields = JSON.parse(gw.form_fields); } catch(e) { fields = []; }
            renderFormFields(fields);
        } else {
            $('#manual-modal-title').html('<i class="fa-solid fa-university text-brand-emerald mr-1"></i> Add Manual Gateway');
            $('#manual-submit-label').text('Save Gateway');
            $('#manual-gw-id').val('');
            renderFormFields([]);
        }
        $('#modal-manual-gw').removeClass('hidden');
    }

    $('#btn-add-manual').on('click', () => openManualModal());
    $(document).on('click', '.btn-edit-manual', function() {
        openManualModal($(this).data('gw-id'));
    });
    $('#close-manual-modal').on('click', () => $('#modal-manual-gw').addClass('hidden'));
    $('#modal-manual-gw').on('click', function(e) { if($(e.target).is(this)) $(this).addClass('hidden'); });

    // ── Form Field Builder ────────────────────────────────────────
    function renderFormFields(fields) {
        const $list = $('#form-field-list').empty();
        fields.forEach((f, i) => appendFieldRow(f, $list));
        syncFormFieldsJson();
    }

    function appendFieldRow(f = {}, $container = null) {
        if (!$container) $container = $('#form-field-list');
        const uid = 'ff_' + Date.now() + '_' + Math.random().toString(36).substr(2,4);
        const types = ['text','textarea','number','email','file','select'];
        $container.append(`
            <div class="flex gap-2 items-center bg-[#070A11] border border-slate-900 rounded-xl px-3 py-2 ff-row" data-uid="${uid}">
                <i class="fa-solid fa-grip-lines text-slate-600 cursor-move flex-shrink-0 text-xs"></i>
                <input type="text" placeholder="Field Label" value="${f.label||''}" class="flex-1 bg-transparent text-white text-xs focus:outline-none ff-label" data-uid="${uid}">
                <select class="bg-[#0E1626] border border-slate-800 text-slate-300 rounded-lg px-2 py-1 text-[10px] ff-type" data-uid="${uid}">
                    ${types.map(t => `<option value="${t}" ${f.type===t?'selected':''}>${t.charAt(0).toUpperCase()+t.slice(1)}</option>`).join('')}
                </select>
                <label class="flex items-center gap-1 text-[10px] text-slate-400 cursor-pointer flex-shrink-0">
                    <input type="checkbox" class="ff-required" data-uid="${uid}" ${f.required?'checked':''}> Req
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
            fields.push({
                label:    $(`.ff-label[data-uid="${uid}"]`).val(),
                name:     $(`.ff-label[data-uid="${uid}"]`).val().toLowerCase().replace(/\s+/g,'_').replace(/[^a-z0-9_]/g,''),
                type:     $(`.ff-type[data-uid="${uid}"]`).val(),
                required: $(`.ff-required[data-uid="${uid}"]`).is(':checked')
            });
        });
        $('#form-fields-json').val(JSON.stringify(fields));
    }

    // ── Save Manual Gateway ───────────────────────────────────────
    $('#form-manual-gw').on('submit', function(e) {
        e.preventDefault();
        syncFormFieldsJson();
        const fd  = new FormData(this);
        const btn = $(this).find('button[type=submit]').prop('disabled', true).text('Saving…');
        $.ajax({ url:'save_deposit.php', type:'POST', data:fd, processData:false, contentType:false,
            success: function(res) {
                if (res.success) { window.showToast('Saved', res.message, 'success'); setTimeout(() => location.reload(), 1300); }
                else window.showToast('Error', res.message, 'error');
                btn.prop('disabled', false).text($('#manual-submit-label').text());
            }, dataType:'json'
        });
    });

    // ── Delete Manual Gateway ─────────────────────────────────────
    $(document).on('click', '.btn-delete-manual', function() {
        const id   = $(this).data('id');
        const name = $(this).data('name');
        if (!confirm(`Delete "${name}"? This cannot be undone.`)) return;
        $.post('save_deposit.php', { action:'delete_manual_gateway', id }, function(res) {
            if (res.success) { window.showToast('Deleted', res.message, 'success'); setTimeout(() => location.reload(), 1200); }
            else window.showToast('Error', res.message, 'error');
        }, 'json');
    });

});
</script>
<script src="../assets/js/app.js"></script>
</body>
</html>
