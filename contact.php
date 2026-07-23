<?php
require_once 'includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_ticket') {
    header('Content-Type: application/json');
    
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $priority = $_POST['priority'] ?? 'Low';
    $message = trim($_POST['message'] ?? '');
    
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields.']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email address.']);
        exit;
    }
    
    if (!in_array($priority, ['Low', 'Medium', 'High'])) {
        $priority = 'Low';
    }
    
    try {
        // Generate unique ticket UID
        do {
            $ticket_uid = 'TK-' . rand(100000, 999999);
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE ticket_uid = ?");
            $stmt->execute([$ticket_uid]);
            $count = $stmt->fetchColumn();
        } while ($count > 0);
        
        $guest_token = bin2hex(random_bytes(16));
        
        // Check if user is logged in to link the ticket
        $user_id = $_SESSION['user_id'] ?? null;
        
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("INSERT INTO tickets (ticket_uid, user_id, name, email, subject, priority, status, guest_token) VALUES (?, ?, ?, ?, ?, ?, 'Open', ?)");
        $stmt->execute([$ticket_uid, $user_id, $name, $email, $subject, $priority, $guest_token]);
        $ticket_id = $pdo->lastInsertId();
        
        // Add initial message as reply
        $stmt = $pdo->prepare("INSERT INTO ticket_replies (ticket_id, sender_type, sender_id, message) VALUES (?, 'User', ?, ?)");
        $stmt->execute([$ticket_id, $user_id, $message]);
        
        $pdo->commit();
        
        $ticket_url = "ticket.php?token=" . $guest_token;
        echo json_encode([
            'status' => 'success', 
            'message' => 'Your support ticket has been created successfully!', 
            'ticket_url' => $ticket_url,
            'ticket_uid' => $ticket_uid
        ]);
        exit;
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

$page_title = "Contact Support | ApexBank";
include 'includes/head.php';
include 'includes/header.php';

// Load dynamic CMS variables
$json_path = 'includes/cms_data.json';
$cms = [];
if (file_exists($json_path)) {
    $cms = json_decode(file_get_contents($json_path), true);
}
?>

<!-- Content Wrapper -->
<section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid-bg">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
        <!-- Col 1: Details -->
        <div class="space-y-8 page-fade-in">
            <div class="space-y-4">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-brand-emerald border border-brand-emerald/20">
                    <i class="fa-solid fa-headset"></i> Support Portal
                </span>
                <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-brand-primary dark:text-white leading-tight">
                    <?php echo htmlspecialchars($cms['contact']['hero_title'] ?? "Get in touch with our team."); ?>
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                    <?php echo htmlspecialchars($cms['contact']['hero_desc'] ?? "Have questions about virtual limits, card verification, or business APIs? Submitting a ticket automatically alerts our support desk."); ?>
                </p>
            </div>
            
            <div class="space-y-6">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 text-brand-emerald flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-phone"></i>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">Phone Support</h4>
                        <p class="text-[11px] text-slate-400"><?php echo htmlspecialchars($cms['contact']['phone'] ?? "1-800-APEX-BANK (24/7 Priority support)"); ?></p>
                    </div>
                </div>
                
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/30 text-brand-blue flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-envelope"></i>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">Email Address</h4>
                        <p class="text-[11px] text-slate-400"><?php echo htmlspecialchars($cms['contact']['email'] ?? "support@apexbank.com (General queries)"); ?></p>
                    </div>
                </div>

                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-cyan-100 dark:bg-cyan-900/30 text-brand-cyan flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-building"></i>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">Global Headquarters</h4>
                        <p class="text-[11px] text-slate-400"><?php echo htmlspecialchars($cms['contact']['address'] ?? "100 Pine Street, Suite 2400, San Francisco, CA 94111"); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Col 2: Ticket Form -->
        <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-8 shadow-premium">
            <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white mb-6">Open Support Ticket</h2>
            
            <form id="contact-ticket-form" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Full Name</label>
                        <input type="text" name="name" required placeholder="John Doe" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Email Address</label>
                        <input type="email" name="email" required placeholder="john@example.com" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                    </div>
                </div>
                
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Subject</label>
                    <input type="text" name="subject" required placeholder="e.g. Card verification issue" class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                </div>
                
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Priority Level</label>
                    <select name="priority" required class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                        <option value="Low">Low (General Inquiry)</option>
                        <option value="Medium">Medium (Account/Card issue)</option>
                        <option value="High">High (Fraud/Payment error)</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-xs text-slate-400 mb-1">Message Detail</label>
                    <textarea name="message" required rows="4" placeholder="Describe the details of your ticket here..." class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full"></textarea>
                </div>

                <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition glow-btn">
                    Submit Ticket
                </button>
            </form>
        </div>
    </div>
</section>

<script>
$(document).ready(function() {
    $('#contact-ticket-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const origText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-2"></i> Submitting ticket...');
        
        $.ajax({
            url: 'contact.php',
            type: 'POST',
            data: form.serialize() + '&action=submit_ticket',
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status === 'success') {
                    form[0].reset();
                    
                    const modalHtml = `
                        <div id="ticket-success-modal" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex justify-center items-center p-4">
                            <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl w-full max-w-md p-8 shadow-premium space-y-6 text-center">
                                <div class="w-16 h-16 rounded-full bg-brand-emerald/10 text-brand-emerald flex items-center justify-center text-3xl mx-auto">
                                    <i class="fa-solid fa-circle-check"></i>
                                </div>
                                <div class="space-y-2">
                                    <h3 class="font-display font-extrabold text-xl text-slate-900 dark:text-white">Ticket Opened successfully!</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Your ticket ID is <strong class="text-brand-emerald font-mono">${res.ticket_uid}</strong>. A confirmation mail has been sent.</p>
                                </div>
                                <div class="bg-slate-50 dark:bg-brand-deep border border-slate-100 dark:border-slate-800 rounded-2xl p-4 text-left space-y-2">
                                    <span class="text-[9px] uppercase font-bold text-slate-400">Direct Access URL:</span>
                                    <input type="text" readonly id="modal-ticket-url" value="${window.location.origin}/payment/${res.ticket_url}" class="bg-white dark:bg-brand-secondary border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 text-xs rounded-lg px-3 py-2 w-full focus:outline-none">
                                    <button onclick="copyTicketUrl()" class="w-full bg-[#1e293b] hover:bg-slate-800 text-white text-[11px] font-semibold py-2 rounded-lg transition">Copy Link</button>
                                </div>
                                <button onclick="$('#ticket-success-modal').remove()" class="w-full bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-3 rounded-xl text-xs shadow-lg transition">
                                    Close Window
                                </button>
                            </div>
                        </div>
                    `;
                    $('body').append(modalHtml);
                    
                    window.showToast('Ticket Created', 'Check the direct link to view status updates.', 'success');
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Failed to communicate with support backend.', 'danger');
            }
        });
    });
});

function copyTicketUrl() {
    const copyText = document.getElementById("modal-ticket-url");
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(copyText.value);
    window.showToast('Copied', 'Ticket URL copied to clipboard.', 'info');
}
</script>

<?php include 'includes/footer.php'; ?>
