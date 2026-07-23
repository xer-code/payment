<?php
require_once '../includes/auth_check.php';

$ticket_uid = trim($_GET['id'] ?? '');
$ticket = null;

if (!empty($ticket_uid)) {
    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE ticket_uid = ? AND user_id = ?");
    $stmt->execute([$ticket_uid, $_SESSION['user_id']]);
    $ticket = $stmt->fetch();
}

if (!$ticket) {
    $page_title = "Ticket Not Found | ApexBank Dashboard";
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
            
            <main class="flex-grow p-4 lg:p-8 flex items-center justify-center">
                <section class="max-w-md mx-auto text-center px-4 page-fade-in space-y-4">
                    <div class="w-16 h-16 rounded-full bg-red-100 dark:bg-red-900/20 text-red-500 flex items-center justify-center text-3xl mx-auto">
                        <i class="fa-solid fa-circle-question"></i>
                    </div>
                    <h2 class="font-display font-extrabold text-xl text-slate-900 dark:text-white">Support Ticket Not Found</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">The ticket you are trying to view does not exist or does not belong to your account.</p>
                    <a href="tickets.php" class="inline-block bg-brand-emerald text-white text-xs font-semibold px-6 py-2.5 rounded-xl shadow-md">Back to Tickets</a>
                </section>
            </main>
            
            <!-- Mobile Navigation Menu -->
            <?php include '../includes/dashboard-mobile-nav.php'; ?>
        </div>
    </div>
    <script src="../assets/js/app.js"></script>
    </body>
    </html>
    <?php
    exit;
}

// Handle Close Ticket POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'close_ticket') {
    header('Content-Type: application/json');
    try {
        $stmt = $pdo->prepare("UPDATE tickets SET status = 'Closed', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$ticket['id']]);
        echo json_encode(['status' => 'success', 'message' => 'Support ticket closed successfully.']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Handle Reply POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply_ticket') {
    header('Content-Type: application/json');
    $reply_msg = trim($_POST['message'] ?? '');
    
    if (empty($reply_msg)) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter a reply message.']);
        exit;
    }
    
    if ($ticket['status'] === 'Closed') {
        echo json_encode(['status' => 'error', 'message' => 'This ticket is closed. Please create a new ticket or ask admin to reopen.']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO ticket_replies (ticket_id, sender_type, sender_id, message) VALUES (?, 'User', ?, ?)");
        $stmt->execute([$ticket['id'], $_SESSION['user_id'], $reply_msg]);
        
        $stmt = $pdo->prepare("UPDATE tickets SET updated_at = NOW(), status = 'Open' WHERE id = ?");
        $stmt->execute([$ticket['id']]);
        
        echo json_encode(['status' => 'success', 'message' => 'Reply posted successfully.']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch all conversation replies
$stmt = $pdo->prepare("SELECT r.*, u.first_name, u.last_name, u.avatar as user_avatar, s.name as staff_name FROM ticket_replies r 
    LEFT JOIN users u ON r.sender_type = 'User' AND r.sender_id = u.id 
    LEFT JOIN staff s ON r.sender_type = 'Staff' AND r.sender_id = s.id 
    WHERE r.ticket_id = ? ORDER BY r.id ASC");
$stmt->execute([$ticket['id']]);
$replies = $stmt->fetchAll();

$page_title = "Ticket #" . $ticket['ticket_uid'] . " | ApexBank Dashboard";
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
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in text-slate-800 dark:text-slate-200 flex flex-col justify-start">
            
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 flex-shrink-0">
                <div class="flex items-center gap-3">
                    <a href="tickets.php" class="w-9 h-9 border border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 rounded-lg flex items-center justify-center hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        <i class="fa-solid fa-arrow-left text-sm"></i>
                    </a>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-mono bg-slate-100 dark:bg-slate-800 text-slate-500 px-2 py-0.5 rounded font-bold">#<?= htmlspecialchars($ticket['ticket_uid']) ?></span>
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full <?= $ticket['priority'] === 'High' ? 'bg-red-500/10 text-red-500' : ($ticket['priority'] === 'Medium' ? 'bg-amber-500/10 text-amber-500' : 'bg-blue-500/10 text-blue-500') ?>"><?= htmlspecialchars($ticket['priority']) ?> Priority</span>
                        </div>
                        <h1 class="font-display font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white mt-1"><?= htmlspecialchars($ticket['subject']) ?></h1>
                    </div>
                </div>
                
                <div class="flex items-center gap-2 self-stretch sm:self-auto justify-between sm:justify-start">
                    <div>
                        <?php if ($ticket['status'] === 'Open'): ?>
                            <span class="bg-emerald-500/10 text-brand-emerald border border-emerald-500/20 text-xs font-bold px-3 py-1 rounded-full">Open</span>
                        <?php elseif ($ticket['status'] === 'Pending'): ?>
                            <span class="bg-amber-500/10 text-amber-500 border border-amber-500/20 text-xs font-bold px-3 py-1 rounded-full">Awaiting Reply</span>
                        <?php else: ?>
                            <span class="bg-red-500/10 text-red-500 border border-red-500/20 text-xs font-bold px-3 py-1 rounded-full">Closed</span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($ticket['status'] !== 'Closed'): ?>
                        <button id="btn-close-ticket" class="bg-red-500/10 hover:bg-red-500 hover:text-white text-red-400 text-xs font-bold px-4 py-1.5 rounded-xl border border-red-500/25 transition">
                            Close Ticket
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Message Thread container -->
            <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium flex-grow flex flex-col justify-between max-h-[60vh] overflow-y-auto mb-6">
                <div class="space-y-6" id="replies-list-container">
                    <?php foreach ($replies as $reply): 
                        $is_staff = ($reply['sender_type'] === 'Staff');
                    ?>
                        <div class="flex gap-3 max-w-2xl <?= $is_staff ? 'mr-auto' : 'ml-auto flex-row-reverse' ?>">
                            <!-- Avatar -->
                            <div class="w-8 h-8 rounded-full flex-shrink-0 flex items-center justify-center overflow-hidden border border-slate-200 dark:border-slate-800">
                                <?php if ($is_staff): ?>
                                    <div class="w-full h-full bg-brand-emerald text-white flex items-center justify-center font-bold text-xs"><i class="fa-solid fa-user-shield"></i></div>
                                <?php else: ?>
                                    <img src="<?= htmlspecialchars(!empty($reply['user_avatar']) ? '../' . $reply['user_avatar'] : 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?q=80&w=128&auto=format&fit=crop') ?>" class="w-full h-full object-cover">
                                <?php endif; ?>
                            </div>
                            
                            <!-- Bubble -->
                            <div class="space-y-1">
                                <div class="flex items-center gap-1.5 text-[10px] text-slate-400 <?= $is_staff ? '' : 'justify-end' ?>">
                                    <span class="font-bold text-slate-700 dark:text-slate-300"><?= htmlspecialchars($is_staff ? $reply['staff_name'] : (($reply['first_name'] ?? '') ? $reply['first_name'] . ' ' . $reply['last_name'] : $ticket['name'])) ?></span>
                                    <?php if ($is_staff): ?>
                                        <span class="bg-brand-emerald/10 text-brand-emerald px-1.5 py-0.2 rounded text-[8px] font-bold"><i class="fa-solid fa-circle-check"></i> Support Staff</span>
                                    <?php endif; ?>
                                    <span>&bull; <?= date('h:i A', strtotime($reply['created_at'])) ?></span>
                                </div>
                                <div class="p-3.5 rounded-2xl text-xs leading-relaxed <?= $is_staff ? 'bg-slate-50 dark:bg-brand-deep text-slate-800 dark:text-slate-200 rounded-tl-none border border-slate-100 dark:border-slate-800' : 'bg-brand-emerald text-white rounded-tr-none' ?>">
                                    <p><?= nl2br(htmlspecialchars($reply['message'])) ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Reply Input box -->
            <?php if ($ticket['status'] !== 'Closed'): ?>
                <div class="bg-white dark:bg-brand-secondary border border-slate-100 dark:border-slate-800 rounded-3xl p-6 shadow-premium">
                    <form id="ticket-reply-form" class="space-y-3">
                        <input type="hidden" name="action" value="reply_ticket">
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Post Response Reply</label>
                            <textarea name="message" required rows="3" placeholder="Write your response message here..." class="bg-slate-50 dark:bg-brand-deep border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 rounded-lg px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full"></textarea>
                        </div>
                        <button type="submit" class="bg-brand-emerald hover:bg-emerald-600 text-white font-semibold py-2.5 px-6 rounded-xl text-xs shadow-md transition float-right flex items-center gap-1.5">
                            <i class="fa-solid fa-paper-plane text-[10px]"></i> Send Response
                        </button>
                        <div class="clear-both"></div>
                    </form>
                </div>
            <?php else: ?>
                <div class="bg-red-500/10 border border-red-500/20 text-red-400 rounded-3xl p-6 text-center font-semibold text-xs shadow-premium">
                    <i class="fa-solid fa-lock mr-1"></i> This ticket is currently closed. If you require further assistance, please open a new support ticket.
                </div>
            <?php endif; ?>
        </main>
        
        <!-- Mobile Navigation Menu -->
        <?php include '../includes/dashboard-mobile-nav.php'; ?>
    </div>
</div>

<script>
$(document).ready(function() {
    // Scroll thread to bottom
    const thread = $('.max-h-\\[60vh\\]');
    if (thread.length) {
        thread.scrollTop(thread[0].scrollHeight);
    }

    // Submit Reply
    $('#ticket-reply-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const btn = form.find('button[type="submit"]');
        const origText = btn.html();
        
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1.5"></i> Sending...');
        
        $.ajax({
            url: window.location.href,
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status === 'success') {
                    window.showToast('Reply Posted', 'Your message has been added to the ticket.', 'success');
                    setTimeout(() => { window.location.reload(); }, 1000);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Failed to submit response.', 'danger');
            }
        });
    });

    // Close Ticket
    $('#btn-close-ticket').on('click', function() {
        if (!confirm('Are you sure you want to resolve and close this support ticket?')) return;
        const btn = $(this);
        btn.prop('disabled', true);
        
        $.ajax({
            url: window.location.href,
            type: 'POST',
            data: { action: 'close_ticket' },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    window.showToast('Ticket Closed', 'The support ticket is now marked as Resolved.', 'success');
                    setTimeout(() => { window.location.reload(); }, 1000);
                } else {
                    btn.prop('disabled', false);
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false);
                window.showToast('Error', 'Failed to close ticket.', 'danger');
            }
        });
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
