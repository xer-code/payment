<?php
require_once '../includes/admin_auth_check.php';
$page_title = "Language Settings | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';
?>

<div class="flex min-h-screen bg-[#070A11]">
    <!-- Admin Sidebar -->
    <?php include '../includes/admin-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen text-slate-350 bg-[#070A11]">
        <!-- Admin Header -->
        <?php include '../includes/admin-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in bg-[#070A11]">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white">Language Management</h1>
                    <p class="text-xs text-slate-500">Configure client translation files, toggle default site localization, and add translation profiles.</p>
                </div>
                
                <button id="btn-add-lang" class="bg-brand-emerald text-white px-4 py-2 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition glow-btn">
                    <i class="fa-solid fa-plus mr-1"></i> Add Language
                </button>
            </div>

            <!-- Language profiles grid layout -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                <!-- Profiles list -->
                <div class="lg:col-span-2 bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium space-y-4">
                    <h3 class="font-display font-bold text-sm text-white">Localization Codes</h3>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="text-[10px] text-slate-500 uppercase tracking-wider border-b border-slate-900 pb-2">
                                    <th class="pb-3 font-semibold">Language</th>
                                    <th class="pb-3 font-semibold">ISO Code</th>
                                    <th class="pb-3 font-semibold text-center">Default</th>
                                    <th class="pb-3 font-semibold text-center">Status</th>
                                    <th class="pb-3 font-semibold text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/60" id="lang-tbody">
                                <!-- Lang 1 -->
                                <tr class="hover:bg-[#111B2E]/30 transition duration-150 lang-row" id="lang-row-en">
                                    <td class="py-4 font-bold text-white">English (US)</td>
                                    <td class="py-4 text-slate-400 font-mono">en-US</td>
                                    <td class="py-4 text-center default-cell">
                                        <span class="text-brand-emerald text-sm"><i class="fa-solid fa-circle-check"></i></span>
                                    </td>
                                    <td class="py-4 text-center">
                                        <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                    </td>
                                    <td class="py-4 text-right">
                                        <button class="text-brand-blue hover:underline font-semibold edit-translations-btn" data-lang="en">Edit Keys</button>
                                    </td>
                                </tr>
                                <!-- Lang 2 -->
                                <tr class="hover:bg-[#111B2E]/30 transition duration-150 lang-row" id="lang-row-es">
                                    <td class="py-4 font-bold text-white">Español (Castellano)</td>
                                    <td class="py-4 text-slate-400 font-mono">es-ES</td>
                                    <td class="py-4 text-center default-cell">
                                        <button class="text-slate-550 hover:text-brand-emerald text-xs set-default-btn" data-lang="es">Set Default</button>
                                    </td>
                                    <td class="py-4 text-center">
                                        <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full">Active</span>
                                    </td>
                                    <td class="py-4 text-right">
                                        <button class="text-brand-blue hover:underline font-semibold edit-translations-btn" data-lang="es">Edit Keys</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Translation mapper editor -->
                <div class="bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium space-y-4">
                    <h3 class="font-display font-bold text-sm text-white flex items-center gap-1.5"><i class="fa-solid fa-book-open text-brand-blue"></i> Key Translation Mapper</h3>
                    
                    <form class="ajax-form space-y-4" data-success-msg="Translation key definitions successfully deployed.">
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Active Language</label>
                            <input type="text" id="mapper-active-lang" readonly value="English (en-US)" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                        </div>
                        
                        <div class="space-y-3">
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 font-mono">welcome_title</label>
                                <input type="text" value="The smarter way to manage your money." class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 font-mono">btn_cta_register</label>
                                <input type="text" value="Open Free Account" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                            </div>
                        </div>

                        <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition">
                            Save Translation File
                        </button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Add Language Modal -->
<div id="add-lang-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-sm p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Add System Language</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form class="ajax-form space-y-4" data-success-msg="New translation schema initialized. Edit keys now!">
            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Language Name</label>
                <input type="text" required placeholder="Français" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
            </div>
            
            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">ISO Language Code</label>
                <input type="text" required placeholder="fr-FR" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition">
                Create Translation Directory
            </button>
        </form>
    </div>
</div>

<!-- Localisation triggers script -->
<script>
$(document).ready(function() {
    $('#btn-add-lang').on('click', function() {
        $('#add-lang-modal').removeClass('hidden').addClass('flex');
    });

    $(document).on('click', '.set-default-btn', function() {
        const lang = $(this).data('lang');
        
        // Reset all default icons
        $('.default-cell').html('<button class="text-slate-550 hover:text-brand-emerald text-xs set-default-btn">Set Default</button>');
        // Rebind data attributes
        $('#lang-row-en .set-default-btn').data('lang', 'en');
        $('#lang-row-es .set-default-btn').data('lang', 'es');
        
        // Highlight active
        $(`#lang-row-${lang} .default-cell`).html('<span class="text-brand-emerald text-sm"><i class="fa-solid fa-circle-check"></i></span>');
        
        window.showToast('Default Localisation Configured', 'System default set to ' + (lang === 'en' ? 'English' : 'Spanish') + '.', 'success');
    });

    $('.edit-translations-btn').on('click', function() {
        const lang = $(this).data('lang');
        $('#mapper-active-lang').val(lang === 'en' ? 'English (en-US)' : 'Español (es-ES)');
        window.showToast('Loading Schema', 'Translation keys loaded for ' + lang + '.', 'info');
    });

    $('.modal-close-btn').on('click', function() {
        $('#add-lang-modal').addClass('hidden').removeClass('flex');
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
