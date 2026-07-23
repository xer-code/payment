/**
 * ApexBank Frontend JavaScript Interface
 * Handle interactive widgets, dark/light mode toggles, mock AJAX workflows, toasts and modals.
 */

$(document).ready(function() {
    // ----------------------------------------------------
    // 1. Dark/Light Theme Handler
    // ----------------------------------------------------
    const themeToggleBtn = $('#theme-toggle');
    
    function toggleTheme() {
        if ($('html').hasClass('dark')) {
            $('html').removeClass('dark');
            document.cookie = "theme=light; path=/; max-age=" + (30*24*60*60);
            updateThemeToggleIcon('light');
        } else {
            $('html').addClass('dark');
            document.cookie = "theme=dark; path=/; max-age=" + (30*24*60*60);
            updateThemeToggleIcon('dark');
        }
    }

    function updateThemeToggleIcon(currentTheme) {
        const icon = themeToggleBtn.find('i');
        if (currentTheme === 'dark') {
            icon.removeClass('fa-moon').addClass('fa-sun');
        } else {
            icon.removeClass('fa-sun').addClass('fa-moon');
        }
    }
    
    themeToggleBtn.on('click', toggleTheme);
    
    // Read theme from cookie
    const getCookie = (name) => {
        let value = `; ${document.cookie}`;
        let parts = value.split(`; ${name}=`);
        if (parts.length === 2) return parts.pop().split(';').shift();
        return null;
    };
    
    const themeCookie = getCookie('theme');
    if (themeCookie) {
        updateThemeToggleIcon(themeCookie);
    }

    // ----------------------------------------------------
    // 2. Mobile Responsive Menus
    // ----------------------------------------------------
    $('#mobile-menu-btn').on('click', function() {
        $('#mobile-nav-menu').toggleClass('hidden');
    });

    $('#sidebar-toggle, #sidebar-close').on('click', function() {
        $('#sidebar-panel').toggleClass('-translate-x-full');
    });

    // ----------------------------------------------------
    // 3. Global Notification Panel Dropdown
    // ----------------------------------------------------
    $('#notification-btn').on('click', function(e) {
        e.stopPropagation();
        $('#notification-dropdown').toggleClass('hidden');
    });
    
    $(document).on('click', function() {
        $('#notification-dropdown').addClass('hidden');
        $('#user-profile-dropdown').addClass('hidden');
    });

    $('#notification-dropdown, #user-profile-dropdown').on('click', function(e) {
        e.stopPropagation();
    });

    $('#user-profile-btn').on('click', function(e) {
        e.stopPropagation();
        $('#user-profile-dropdown').toggleClass('hidden');
    });

    // ----------------------------------------------------
    // 4. Toast Notification Manager
    // ----------------------------------------------------
    window.showToast = function(title, message, type = 'success') {
        const toastId = 'toast-' + Math.floor(Math.random() * 1000000);
        
        let bgColor = 'bg-brand-emerald';
        let icon = 'fa-circle-check';
        if (type === 'danger') {
            bgColor = 'bg-red-500';
            icon = 'fa-circle-xmark';
        } else if (type === 'warning') {
            bgColor = 'bg-amber-500';
            icon = 'fa-triangle-exclamation';
        } else if (type === 'info') {
            bgColor = 'bg-brand-blue';
            icon = 'fa-circle-info';
        }

        const toastHtml = `
            <div id="${toastId}" class="flex items-center w-full max-w-xs p-4 text-gray-500 bg-white rounded-xl shadow-premium dark:text-gray-400 dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 transition-all duration-300 translate-x-full" role="alert">
                <div class="inline-flex items-center justify-center flex-shrink-0 w-8 h-8 text-white ${bgColor} rounded-lg">
                    <i class="fa-solid ${icon}"></i>
                </div>
                <div class="ms-3 text-sm font-normal">
                    <span class="font-semibold text-gray-900 dark:text-white block">${title}</span>
                    <span class="text-xs text-gray-500 dark:text-slate-400">${message}</span>
                </div>
                <button type="button" class="ms-auto -mx-1.5 -my-1.5 bg-white text-gray-400 hover:text-gray-900 rounded-lg p-1.5 hover:bg-gray-100 inline-flex items-center justify-center h-8 w-8 dark:text-gray-500 dark:hover:text-white dark:bg-transparent dark:hover:bg-slate-700" onclick="$('#${toastId}').remove()" aria-label="Close">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
        `;

        // Create container if not exists
        let container = $('#toast-container');
        if (container.length === 0) {
            $('body').append('<div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-3"></div>');
            container = $('#toast-container');
        }

        container.append(toastHtml);
        
        // Slide in
        setTimeout(() => {
            $(`#${toastId}`).removeClass('translate-x-full');
        }, 100);

        // Slide out and remove
        setTimeout(() => {
            $(`#${toastId}`).addClass('translate-x-full opacity-0');
            setTimeout(() => {
                $(`#${toastId}`).remove();
            }, 300);
        }, 5000);
    };

    // ----------------------------------------------------
    // 5. AJAX Form Simulators
    // ----------------------------------------------------
    $('form.ajax-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('[type="submit"]');
        const originalBtnHtml = submitBtn.html();
        
        // Form validations check
        let isValid = true;
        form.find('[required]').each(function() {
            if ($(this).val().trim() === '') {
                isValid = false;
                $(this).addClass('border-red-500 focus:ring-red-500');
            } else {
                $(this).removeClass('border-red-500 focus:ring-red-500');
            }
        });

        if (!isValid) {
            window.showToast('Validation Error', 'Please complete all required fields.', 'danger');
            return;
        }

        // Apply loader animation to button
        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-2"></i> Processing...');

        // Check if form requires OTP Verification
        if (form.data('otp-required') === true) {
            setTimeout(() => {
                submitBtn.html(originalBtnHtml).prop('disabled', false);
                // Reveal OTP Modal
                $('#otp-modal').removeClass('hidden').addClass('flex');
                // Store form reference on modal
                $('#otp-modal').data('pending-form', form);
            }, 1000);
            return;
        }

        // Simulate AJAX request latency
        setTimeout(() => {
            submitBtn.html(originalBtnHtml).prop('disabled', false);
            
            // Show Success Notification
            const successMsg = form.data('success-msg') || 'Operation completed successfully.';
            window.showToast('Request Success', successMsg, 'success');
            
            // Reset form
            form[0].reset();
            
            // Trigger optional page-specific update callback
            if (typeof window.onFormSuccess === 'function') {
                window.onFormSuccess(form);
            }
        }, 1500);
    });

    // Handle OTP input validation
    $('#otp-submit-btn').on('click', function() {
        const enteredOtp = $('#otp-code-input').val();
        if (enteredOtp.length !== 6) {
            window.showToast('Invalid OTP', 'Please enter a valid 6-digit verification code.', 'danger');
            return;
        }

        const submitBtn = $(this);
        const originalBtnHtml = submitBtn.html();
        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-2"></i> Verifying...');

        setTimeout(() => {
            submitBtn.html(originalBtnHtml).prop('disabled', false);
            $('#otp-modal').addClass('hidden').removeClass('flex');
            $('#otp-code-input').val('');

            const parentForm = $('#otp-modal').data('pending-form');
            if (parentForm) {
                const successMsg = parentForm.data('success-msg') || 'Transfer executed successfully.';
                window.showToast('Transfer Completed', successMsg, 'success');
                
                // Update dynamic values in UI if required
                if (parentForm.attr('id') === 'transfer-form') {
                    // Update user's available balance in UI
                    const transferAmount = parseFloat($('#transfer-amount').val());
                    const balanceEl = $('.wallet-balance-num');
                    if (balanceEl.length && !isNaN(transferAmount)) {
                        let currentBal = parseFloat(balanceEl.first().text().replace(/[$,]/g, ''));
                        let newBal = currentBal - transferAmount;
                        if (newBal >= 0) {
                            balanceEl.each(function() {
                                $(this).text('$' + newBal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
                            });
                            // Add transaction record dynamically
                            addMockTransactionRecord('Transfer Out', '-' + transferAmount, 'brand-emerald');
                        }
                    }
                }
                parentForm[0].reset();
            }
        }, 1200);
    });

    // Helper to add mock transaction to DOM
    function addMockTransactionRecord(type, amount, colorClass) {
        const today = new Date().toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        const time = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        
        const markup = `
            <tr class="border-b border-slate-100 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors duration-150">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </div>
                        <div>
                            <p class="font-medium text-slate-900 dark:text-white">${type}</p>
                            <p class="text-xs text-slate-400">Pending Authorization</p>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-slate-500 dark:text-slate-400 text-sm">
                    ${today}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-slate-500 dark:text-slate-400 text-sm">
                    ${time}
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 dark:text-slate-300">
                    Online Banking
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-semibold text-red-500">
                    $${Math.abs(parseFloat(amount)).toFixed(2)}
                </td>
            </tr>
        `;
        
        $('#transactions-tbody').prepend(markup);
        // Remove empty state message if any
        $('#transactions-empty-state').addClass('hidden');
    }

    // Modal Close
    $('.modal-close-btn').on('click', function() {
        $(this).closest('.modal-container').addClass('hidden').removeClass('flex');
    });

    // ----------------------------------------------------
    // 6. Dynamic Calculator Widgets
    // ----------------------------------------------------
    // Savings Calculator (FDR / DPS)
    if ($('#savings-calc-btn').length > 0) {
        function calculateSavings() {
            const type = $('#savings-type').val();
            const principal = parseFloat($('#savings-amount').val()) || 0;
            const years = parseFloat($('#savings-years').val()) || 1;
            
            let rate = 0.045; // default 4.5%
            if (type === 'FDR') {
                rate = years >= 5 ? 0.085 : (years >= 3 ? 0.075 : 0.060);
            } else { // DPS
                rate = years >= 5 ? 0.075 : (years >= 3 ? 0.065 : 0.055);
            }
            
            let finalAmount = 0;
            let interest = 0;
            
            if (type === 'FDR') {
                // Compound Interest: A = P(1 + r/n)^(nt)
                // Assuming compound monthly
                finalAmount = principal * Math.pow((1 + rate/12), (12 * years));
                interest = finalAmount - principal;
            } else {
                // Monthly deposit DPS formula
                // M = P * [ ( (1 + r/n)^(nt) - 1 ) / (r/n) ] * (1 + r/n)
                const monthlyRate = rate / 12;
                const months = years * 12;
                finalAmount = principal * ((Math.pow(1 + monthlyRate, months) - 1) / monthlyRate) * (1 + monthlyRate);
                interest = finalAmount - (principal * months);
            }
            
            $('#calc-rate-display').text((rate * 100).toFixed(1) + '%');
            $('#calc-interest-display').text('$' + interest.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            $('#calc-total-display').text('$' + finalAmount.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        }

        $('#savings-type, #savings-amount, #savings-years').on('input change', calculateSavings);
        calculateSavings(); // Trigger initial
    }

    // Loan Calculator
    if ($('#loan-calc-btn').length > 0) {
        function calculateLoan() {
            const principal = parseFloat($('#loan-amount').val()) || 0;
            const termMonths = parseFloat($('#loan-term').val()) || 12;
            const loanType = $('#loan-category').val();
            
            let rate = 0.095; // default 9.5%
            if (loanType === 'Home') rate = 0.065;
            else if (loanType === 'Car') rate = 0.085;
            else if (loanType === 'Business') rate = 0.105;
            
            const monthlyRate = rate / 12;
            // Amortization formula: M = P * [r(1+r)^n] / [(1+r)^n - 1]
            let monthlyInstallment = 0;
            if (principal > 0 && termMonths > 0) {
                const compoundFactor = Math.pow(1 + monthlyRate, termMonths);
                monthlyInstallment = principal * (monthlyRate * compoundFactor) / (compoundFactor - 1);
            }
            
            const totalRepayment = monthlyInstallment * termMonths;
            const totalInterest = totalRepayment - principal;
            
            $('#loan-rate-display').text((rate * 100).toFixed(1) + '%');
            $('#loan-monthly-display').text('$' + monthlyInstallment.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            $('#loan-total-display').text('$' + totalRepayment.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            $('#loan-interest-display').text('$' + totalInterest.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        }

        $('#loan-category, #loan-amount, #loan-term').on('input change', calculateLoan);
        calculateLoan();
    }
});
