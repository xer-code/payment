<!-- Public Footer Section -->
<footer class="mt-auto bg-slate-900 text-slate-400 border-t border-slate-800 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <!-- Col 1: Brand -->
            <div class="space-y-4">
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>index.php" class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-gradient-to-tr from-brand-blue to-brand-emerald flex items-center justify-center text-white font-bold text-base">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
                    <span class="font-display font-extrabold text-xl tracking-tight text-white">
                        Apex<span class="text-brand-emerald">Bank</span>
                    </span>
                </a>
                <p class="text-sm text-slate-400 leading-relaxed">
                    World-class modern digital banking system. Safe, lightning-fast, premium virtual card design, high yields, and global transaction monitors.
                </p>
                <div class="flex items-center gap-4 text-slate-500">
                    <a href="#" class="hover:text-brand-emerald transition-colors"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#" class="hover:text-brand-emerald transition-colors"><i class="fa-brands fa-twitter"></i></a>
                    <a href="#" class="hover:text-brand-emerald transition-colors"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#" class="hover:text-brand-emerald transition-colors"><i class="fa-brands fa-linkedin"></i></a>
                </div>
            </div>

            <!-- Col 2: Solutions -->
            <div>
                <h4 class="text-white font-semibold text-sm mb-4 tracking-wider uppercase">Solutions</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>services.php" class="hover:text-white transition-colors">Personal Accounts</a></li>
                    <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>services.php" class="hover:text-white transition-colors">Business Dashboards</a></li>
                    <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>features.php" class="hover:text-white transition-colors">Virtual Card Management</a></li>
                    <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>referral.php" class="hover:text-white transition-colors">Referral Program</a></li>
                    <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>mobile-app.php" class="hover:text-white transition-colors">Mobile App Showcase</a></li>
                </ul>
            </div>

            <!-- Col 3: Resources & Trust -->
            <div>
                <h4 class="text-white font-semibold text-sm mb-4 tracking-wider uppercase">Trust & Safety</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>security-info.php" class="hover:text-white transition-colors">Security Center</a></li>
                    <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>kyc-info.php" class="hover:text-white transition-colors">KYC Verification Info</a></li>
                    <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>blog.php" class="hover:text-white transition-colors">Fintech Blog</a></li>
                    <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>faq.php" class="hover:text-white transition-colors">Help & FAQ</a></li>
                    <li><a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>contact.php" class="hover:text-white transition-colors">Support Portal</a></li>
                </ul>
            </div>

            <!-- Col 4: Newsletter -->
            <div>
                <h4 class="text-white font-semibold text-sm mb-4 tracking-wider uppercase">Newsletter</h4>
                <p class="text-xs text-slate-400 mb-4 leading-relaxed">
                    Subscribe to receive latest updates, security alerts, and financial insights.
                </p>
                <form class="ajax-form flex gap-2" data-success-msg="Thank you for subscribing to our newsletter!">
                    <input type="email" placeholder="Your email address" required class="bg-slate-800 border border-slate-700 text-white placeholder-slate-500 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                    <button type="submit" class="bg-brand-emerald text-white px-3 py-2 rounded-lg text-xs font-semibold hover:bg-emerald-600 transition-colors">
                        Join
                    </button>
                </form>
            </div>
        </div>

        <hr class="border-slate-800 my-8">

        <div class="flex flex-col sm:flex-row justify-between items-center text-xs text-slate-500 gap-4">
            <p>&copy; <?php echo date('Y'); ?> ApexBank. All rights reserved. Designed with premium fintech standards.</p>
            <div class="flex gap-4">
                <a href="#" class="hover:text-white">Privacy Policy</a>
                <a href="#" class="hover:text-white">Terms of Service</a>
                <a href="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>admin/index.php" class="hover:text-white font-semibold flex items-center gap-1"><i class="fa-solid fa-lock text-brand-emerald"></i> Admin Login</a>
            </div>
        </div>
    </div>
</footer>

<!-- Toast notification container -->
<div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-3"></div>

<!-- Scripts -->
<script src="<?php echo isset($path_prefix) ? $path_prefix : ''; ?>assets/js/app.js"></script>
</body>
</html>
