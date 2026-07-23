<?php
require_once '../includes/auth_check.php';

// Handle POST request to create a ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_ticket') {
    header('Content-Type: application/json');
    $subject = trim($_POST['subject'] ?? '');
    $priority = $_POST['priority'] ?? 'Low';
    $message = trim($_POST['message'] ?? '');
    
    if (empty($subject) || empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter both subject and details.']);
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
        
        $pdo->beginTransaction();
        
        // Link to user profile details
        $name = ($current_user['first_name'] ?? '') . ' ' . ($current_user['last_name'] ?? '');
        $email = $current_user['email'];
        
        $stmt = $pdo->prepare("INSERT INTO tickets (ticket_uid, user_id, name, email, subject, priority, status) VALUES (?, ?, ?, ?, ?, ?, 'Open')");
        $stmt->execute([$ticket_uid, $_SESSION['user_id'], $name, $email, $subject, $priority]);
        $ticket_id = $pdo->lastInsertId();
        
        // Add initial message
        $stmt = $pdo->prepare("INSERT INTO ticket_replies (ticket_id, sender_type, sender_id, message) VALUES (?, 'User', ?, ?)");
        $stmt->execute([$ticket_id, $_SESSION['user_id'], $message]);
        
        $pdo->commit();
        
        echo json_encode(['status' => 'success', 'message' => 'Support ticket created successfully!']);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch all tickets created by this user
$stmt = $pdo->prepare("SELECT * FROM tickets WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$_SESSION['user_id']]);
$user_tickets = $stmt->fetchAll();

$page_title = "Support Tickets | ApexBank Dashboard";
$path_prefix = "../";
include '../includes/head.php';
?>

<div class="flex min-h-screen bg-brand-lightbg dark:bg-brand-deep">
    <!-- Sidebar -->
    <?php include '../includes/dashboard-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen">
        <!-- Dashboard Header -->
        <?php include '../includes/dashboard-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in text-slate-800 dark:text-slate-200">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white flex items-center gap-2">
                        <i class="fa-solid fa-headset text-brand-emerald"></i>
                        <span>Support Ticket Center</span>
                    </h1>
                    <p class="text-xs text-slate-400">Open a new inquiry, view correspondence log, and resolve banking disputes.</p>
                </div>
                
                <button id="btn-open-ticket" class="bg-brand-emerald text-white px-4 py-2 rounded-xl text-xs font-semibold hover:bg-emerald-650 transition glow-btn flex items-center gap-1.5 shadow-md">
                    <i class="fa-solid fa-plus"></i> Open New Ticket
                </button>
            </div>

            <!-- Tickets Table Card -->
            <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl shadow-premium overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-500 uppercase tracking-wider bg-slate-50 dark:bg-brand-deep/30 border-b border-slate-100 dark:border-slate-800">
                                <th class="px-6 py-4 font-semibold">Ticket ID</th>
                                <th class="px-6 py-4 font-semibold">Subject</th>
                                <th class="px-6 py-4 font-semibold text-center">Priority</th>
                                <th class="px-6 py-4 font-semibold">Last Updated</th>
                                <th class="px-6 py-4 font-semibold text-center">Status</th>
                                <th class="px-6 py-4 font-semibold text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-850">
                            <?php if (empty($user_tickets)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-slate-500">
                                        <i class="fa-solid fa-folder-open text-lg mb-2 block"></i>
                                        You have no support tickets logged in the system.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($user_tickets as $ticket): ?>
                                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition duration-150">
                                        <td class="px-6 py-4 font-mono font-bold text-slate-900 dark:text-white">
                                            #<?php echo htmlspecialchars($ticket['ticket_uid']); ?>
                                        </td>
                                        <td class="px-6 py-4 font-semibold text-slate-800 dark:text-slate-200">
                                            <?php echo htmlspecialchars($ticket['subject']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full <?php echo $ticket['priority'] === 'High' ? 'bg-red-500/10 text-red-500' : ($ticket['priority'] === 'Medium' ? 'bg-amber-500/10 text-amber-500' : 'bg-blue-500/10 text-blue-500'); ?>">
                                                <?php echo htmlspecialchars($ticket['priority']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-slate-400 font-mono">
                                            <?php echo date('M d, Y • h:i A', strtotime($ticket['updated_at'])); ?>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <?php if ($ticket['status'] === 'Open'): ?>
                                                <span class="bg-emerald-500/10 text-brand-emerald text-[9px] font-bold px-2.5 py-0.5 rounded-full border border-emerald-500/20">Open</span>
                                            <?php elseif ($ticket['status'] === 'Pending'): ?>
                                                <span class="bg-amber-500/10 text-amber-500 text-[9px] font-bold px-2.5 py-0.5 rounded-full border border-amber-500/20">Awaiting Action</span>
                                            <?php else: ?>
                                                <span class="bg-red-500/10 text-red-500 text-[9px] font-bold px-2.5 py-0.5 rounded-full border border-red-500/20">Closed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <a href="ticket.php?id=<?php echo htmlspecialchars($ticket['ticket_uid']); ?>" class="inline-flex items-center gap-1 bg-slate-50 dark:bg-brand-deep hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 px-3 py-1.5 rounded-lg font-bold transition">
                                                <i class="fa-solid fa-comments"></i> View Conversation
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
        
        <!-- Mobile Navigation Menu -->
        <?php include '../includes/dashboard-mobile-nav.php'; ?>
    </div>
</div>

<!-- Open Ticket Modal -->
<div id="open-ticket-modal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm justify-center items-center p-4 modal-container">
    <div class="bg-white dark:bg-[#0E1626] border border-slate-200 dark:border-slate-800 rounded-3xl w-full max-w-md p-6 shadow-2xl space-y-4 text-slate-800 dark:text-white">
        <div class="flex justify-between items-start">
            <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white">Submit New Support Ticket</h3>
            <button class="w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center modal-close-btn">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="open-ticket-form" class="space-y-4 text-xs">
            <input type="hidden" name="action" value="create_ticket">
            
            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Subject / Topic *</label>
                <input type="text" name="subject" required placeholder="e.g. Card verification timeout" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
            </div>
            
            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Priority Level *</label>
                <select name="priority" required class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full">
                    <option value="Low">Low (General Query)</option>
                    <option value="Medium">Medium (Account/Card issue)</option>
                    <option value="High">High (Immediate/Payment error)</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Message Detail *</label>
                <textarea name="message" required placeholder="Please provide specific details..." rows="4" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 focus:outline-none w-full"></textarea>
            </div>

            <button type="submit" class="w-full bg-brand-emerald hover:bg-emerald-650 text-white font-semibold py-2.5 rounded-xl text-xs shadow-md transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-save"></i> Submit Ticket
            </button>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#btn-open-ticket').on('click', function() {
        $('#open-ticket-modal').removeClass('hidden').addClass('flex');
    });

    $('#open-ticket-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const origText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1.5"></i> Registering ticket...');
        
        $.ajax({
            url: 'tickets.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status === 'success') {
                    window.showToast('Ticket Opened', 'Support ticket has been successfully registered.', 'success');
                    form[0].reset();
                    $('#open-ticket-modal').addClass('hidden').removeClass('flex');
                    setTimeout(() => { window.location.reload(); }, 1000);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Failed to submit ticket request.', 'danger');
            }
        });
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
