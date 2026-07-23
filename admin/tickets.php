<?php
require_once '../includes/admin_auth_check.php';

// Handle AJAX actions (Reply, Close, Reopen)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    $ticket_id = intval($_POST['ticket_id'] ?? 0);
    
    if ($ticket_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid ticket ID.']);
        exit;
    }
    
    // Check if ticket exists
    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ?");
    $stmt->execute([$ticket_id]);
    $ticket_item = $stmt->fetch();
    
    if (!$ticket_item) {
        echo json_encode(['status' => 'error', 'message' => 'Ticket not found.']);
        exit;
    }
    
    if ($action === 'reply_ticket') {
        $message = trim($_POST['message'] ?? '');
        if (empty($message)) {
            echo json_encode(['status' => 'error', 'message' => 'Message details are required.']);
            exit;
        }
        if ($ticket_item['status'] === 'Closed') {
            echo json_encode(['status' => 'error', 'message' => 'This ticket is closed. Reopen it to reply.']);
            exit;
        }
        
        try {
            $pdo->beginTransaction();
            // Insert reply
            $stmt = $pdo->prepare("INSERT INTO ticket_replies (ticket_id, sender_type, sender_id, message) VALUES (?, 'Staff', ?, ?)");
            $stmt->execute([$ticket_id, $_SESSION['staff_id'], $message]);
            
            // Update status to Pending (awaiting user action/response)
            $stmt = $pdo->prepare("UPDATE tickets SET status = 'Pending', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$ticket_id]);
            
            $pdo->commit();
            echo json_encode(['status' => 'success', 'message' => 'Response posted successfully.']);
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
    
    if ($action === 'close_ticket') {
        try {
            $stmt = $pdo->prepare("UPDATE tickets SET status = 'Closed', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$ticket_id]);
            echo json_encode(['status' => 'success', 'message' => 'Ticket successfully marked as closed.']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
    
    if ($action === 'reopen_ticket') {
        try {
            $stmt = $pdo->prepare("UPDATE tickets SET status = 'Open', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$ticket_id]);
            echo json_encode(['status' => 'success', 'message' => 'Ticket successfully reopened.']);
            exit;
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
}

// Fetch all tickets ordered by status (Open first, then Pending, then Closed) and updated_at DESC
$stmt = $pdo->prepare("SELECT * FROM tickets ORDER BY CASE WHEN status = 'Open' THEN 1 WHEN status = 'Pending' THEN 2 ELSE 3 END, updated_at DESC");
$stmt->execute();
$tickets = $stmt->fetchAll();

// Find selected ticket
$selected_ticket_uid = trim($_GET['id'] ?? '');
$selected_ticket = null;

if (!empty($selected_ticket_uid)) {
    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE ticket_uid = ?");
    $stmt->execute([$selected_ticket_uid]);
    $selected_ticket = $stmt->fetch();
}

if (!$selected_ticket && !empty($tickets)) {
    $selected_ticket = $tickets[0];
}

// Fetch replies for selected ticket
$replies = [];
if ($selected_ticket) {
    $stmt = $pdo->prepare("SELECT r.*, u.first_name, u.last_name, u.avatar as user_avatar, s.name as staff_name FROM ticket_replies r 
        LEFT JOIN users u ON r.sender_type = 'User' AND r.sender_id = u.id 
        LEFT JOIN staff s ON r.sender_type = 'Staff' AND r.sender_id = s.id 
        WHERE r.ticket_id = ? ORDER BY r.id ASC");
    $stmt->execute([$selected_ticket['id']]);
    $replies = $stmt->fetchAll();
}

$page_title = "Support Tickets | ApexBank Console";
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
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in bg-[#070A11] flex flex-col h-[calc(100vh-4rem)]">
            <div class="flex justify-between items-center flex-shrink-0">
                <div>
                    <h1 class="font-display font-extrabold text-xl sm:text-2xl text-white">Support Ticket Center</h1>
                    <p class="text-xs text-slate-500">Communicate with customers, resolve issues, and log resolutions.</p>
                </div>
            </div>

            <!-- Workspace split -->
            <div class="flex-grow grid grid-cols-1 lg:grid-cols-3 gap-6 overflow-hidden pb-4">
                <!-- Ticket List Panel -->
                <div class="bg-[#0E1626] border border-slate-900 rounded-3xl p-4 overflow-y-auto space-y-3 h-full flex flex-col">
                    <h3 class="font-display font-bold text-xs text-white uppercase tracking-wider mb-2 flex-shrink-0">Inbound Tickets</h3>
                    
                    <!-- Real-time search bar -->
                    <div class="mb-2 flex-shrink-0">
                        <input type="text" id="ticket-search" placeholder="Search ticket, client or subject..." class="bg-[#070A11] border border-slate-800 text-white placeholder-slate-500 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full">
                    </div>

                    <div class="space-y-3 overflow-y-auto flex-grow pr-1" id="tickets-list-container">
                        <?php if (empty($tickets)): ?>
                            <div class="text-center py-8 text-slate-500 text-xs">
                                <i class="fa-solid fa-folder-open text-lg mb-2 block"></i>
                                No support tickets found.
                            </div>
                        <?php else: ?>
                            <?php foreach ($tickets as $ticket_item): 
                                $is_selected = ($selected_ticket && $selected_ticket['id'] === $ticket_item['id']);
                                $time_diff = time() - strtotime($ticket_item['updated_at']);
                                $time_str = "";
                                if ($time_diff < 60) {
                                    $time_str = 'just now';
                                } elseif ($time_diff < 3600) {
                                    $time_str = round($time_diff / 60) . ' mins ago';
                                } elseif ($time_diff < 86400) {
                                    $time_str = round($time_diff / 3600) . ' hrs ago';
                                } else {
                                    $time_str = date('M d, h:i A', strtotime($ticket_item['updated_at']));
                                }
                                
                                $status_color = 'text-slate-500';
                                if ($ticket_item['status'] === 'Open') {
                                    $status_color = 'text-brand-emerald';
                                } elseif ($ticket_item['status'] === 'Pending') {
                                    $status_color = 'text-amber-500';
                                }
                                
                                $bg_class = $is_selected ? 'bg-[#121B2E] border-brand-emerald/40' : 'bg-[#090F1B] border-slate-900 hover:bg-[#121B2E]/50';
                                $text_color = $is_selected ? 'text-white' : 'text-slate-300';
                            ?>
                                <a href="?id=<?= htmlspecialchars($ticket_item['ticket_uid']) ?>" class="w-full text-left p-3.5 rounded-2xl border transition block space-y-1.5 ticket-list-item <?= $bg_class ?>" 
                                   data-name="<?= htmlspecialchars($ticket_item['name']) ?>" 
                                   data-subject="<?= htmlspecialchars($ticket_item['subject']) ?>" 
                                   data-uid="<?= htmlspecialchars($ticket_item['ticket_uid']) ?>">
                                    <div class="flex justify-between items-center text-[10px]">
                                        <span class="font-bold <?= $text_color ?>"><?= htmlspecialchars($ticket_item['name']) ?></span>
                                        <span class="text-[9px] <?= $status_color ?> font-semibold uppercase"><?= htmlspecialchars($ticket_item['status']) ?></span>
                                    </div>
                                    <p class="font-bold text-xs <?= $text_color ?> leading-tight"><?= htmlspecialchars($ticket_item['subject']) ?></p>
                                    <div class="flex justify-between items-center text-[9px] text-slate-550">
                                        <span>ID: <?= htmlspecialchars($ticket_item['ticket_uid']) ?></span>
                                        <span><?= $time_str ?></span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Chat Workspace Panel -->
                <div class="lg:col-span-2 bg-[#0E1626] border border-slate-900 rounded-3xl overflow-hidden flex flex-col justify-between h-full">
                    <?php if (!$selected_ticket): ?>
                        <div class="flex-grow p-6 flex flex-col items-center justify-center text-center space-y-2">
                            <div class="w-16 h-16 rounded-full bg-[#121B2E] text-slate-500 flex items-center justify-center text-2xl mx-auto mb-2">
                                <i class="fa-solid fa-comments"></i>
                            </div>
                            <h3 class="font-display font-bold text-sm text-white">No Ticket Selected</h3>
                            <p class="text-xs text-slate-500 max-w-xs">Select a support ticket from the inbound feed list or await new customer submissions.</p>
                        </div>
                    <?php else: ?>
                        <!-- Top header bar -->
                        <div class="px-6 py-4 bg-[#0c1220] border-b border-slate-900 flex justify-between items-center flex-shrink-0">
                            <div>
                                <h3 class="font-display font-bold text-sm text-white flex items-center gap-2">
                                    <?= htmlspecialchars($selected_ticket['name']) ?>
                                    <?= $selected_ticket['user_id'] 
                                        ? '<span class="text-[8px] bg-blue-500/10 text-blue-400 border border-blue-500/20 px-1.5 py-0.5 rounded font-mono">USER</span>' 
                                        : '<span class="text-[8px] bg-amber-500/10 text-amber-400 border border-amber-500/20 px-1.5 py-0.5 rounded font-mono">GUEST</span>' 
                                    ?>
                                </h3>
                                <p class="text-[10px] text-slate-500 mt-0.5">Subject: <?= htmlspecialchars($selected_ticket['subject']) ?> &bull; <?= htmlspecialchars($selected_ticket['email']) ?></p>
                            </div>
                            
                            <div class="flex items-center gap-2">
                                <span class="bg-brand-emerald/10 text-brand-emerald text-[9px] font-bold px-2 py-0.5 rounded-full border border-brand-emerald/20 font-mono" id="chat-header-id"><?= htmlspecialchars($selected_ticket['ticket_uid']) ?></span>
                                
                                <?php if ($selected_ticket['status'] !== 'Closed'): ?>
                                    <button id="btn-close-ticket" data-id="<?= $selected_ticket['id'] ?>" class="bg-red-500/10 hover:bg-red-500 hover:text-white text-red-400 text-[10px] font-bold px-3 py-1 rounded-xl border border-red-500/25 transition">
                                        Close Ticket
                                    </button>
                                <?php else: ?>
                                    <button id="btn-reopen-ticket" data-id="<?= $selected_ticket['id'] ?>" class="bg-emerald-500/10 hover:bg-brand-emerald hover:text-white text-brand-emerald text-[10px] font-bold px-3 py-1 rounded-xl border border-brand-emerald/25 transition">
                                        Reopen Ticket
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Chat Message stream -->
                        <div class="flex-grow p-6 overflow-y-auto space-y-4" id="chat-messages-container">
                            <?php if (empty($replies)): ?>
                                <div class="text-center text-slate-500 text-xs py-8">
                                    No messages found.
                                </div>
                            <?php else: ?>
                                <?php foreach ($replies as $reply_item): 
                                    $is_staff = ($reply_item['sender_type'] === 'Staff');
                                ?>
                                    <div class="flex items-end gap-3 max-w-lg <?= $is_staff ? 'ml-auto flex-row-reverse' : '' ?>">
                                        <!-- Avatar -->
                                        <div class="w-7 h-7 rounded-full flex-shrink-0 flex items-center justify-center overflow-hidden border border-slate-800 bg-[#070A11]">
                                            <?php if ($is_staff): ?>
                                                <div class="w-full h-full bg-brand-emerald text-white flex items-center justify-center font-bold text-[10px]"><i class="fa-solid fa-user-shield"></i></div>
                                            <?php else: ?>
                                                <?php if ($reply_item['user_avatar']): ?>
                                                    <img src="<?= htmlspecialchars($path_prefix . $reply_item['user_avatar']) ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <div class="w-full h-full text-slate-400 flex items-center justify-center font-bold text-[10px]"><?= strtoupper(substr($selected_ticket['name'], 0, 1)) ?></div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Message Bubble -->
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-1.5 text-[8px] text-slate-500 <?= $is_staff ? 'justify-end' : '' ?>">
                                                <span class="font-bold text-slate-400"><?= htmlspecialchars($is_staff ? ($reply_item['staff_name'] ?? 'Support Staff') : $selected_ticket['name']) ?></span>
                                                <span>&bull; <?= date('M d, h:i A', strtotime($reply_item['created_at'])) ?></span>
                                            </div>
                                            <div class="p-3 rounded-2xl text-xs <?= $is_staff 
                                                ? 'bg-brand-emerald text-white rounded-br-none' 
                                                : 'bg-[#121B2E] text-slate-200 border border-slate-800 rounded-bl-none' ?>">
                                                <p class="leading-relaxed whitespace-pre-line"><?= htmlspecialchars($reply_item['message']) ?></p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Input reply bar -->
                        <?php if ($selected_ticket['status'] !== 'Closed'): ?>
                            <form id="chat-reply-form" class="p-4 bg-[#0c1220] border-t border-slate-900 flex gap-2 flex-shrink-0 w-full">
                                <input type="hidden" name="action" value="reply_ticket">
                                <input type="hidden" name="ticket_id" value="<?= $selected_ticket['id'] ?>">
                                <input type="text" name="message" id="chat-reply-input" placeholder="Type reply message to <?= htmlspecialchars(explode(' ', $selected_ticket['name'])[0]) ?>..." class="bg-[#070A11] border border-slate-800 text-white placeholder-slate-500 rounded-xl px-4 py-2.5 text-xs focus:outline-none focus:ring-1 focus:ring-brand-emerald w-full" required autocomplete="off">
                                <button type="submit" id="chat-reply-btn" class="bg-brand-emerald hover:bg-emerald-600 text-white px-4 rounded-xl text-xs font-semibold flex items-center justify-center transition">
                                    <i class="fa-solid fa-paper-plane"></i>
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="p-4 bg-[#0c1220] border-t border-slate-900 text-center text-xs text-red-400 font-semibold flex items-center justify-center gap-1.5 flex-shrink-0">
                                <i class="fa-solid fa-lock text-[10px]"></i> This ticket is closed. Reopen the ticket to send a reply.
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Chat interactions script -->
<script>
$(document).ready(function() {
    // Scroll chat message stream to bottom
    const container = $('#chat-messages-container');
    if (container.length) {
        container.scrollTop(container[0].scrollHeight);
    }

    // In-page search filtering for tickets
    $('#ticket-search').on('keyup', function() {
        const query = $(this).val().toLowerCase();
        $('.ticket-list-item').each(function() {
            const name = ($(this).data('name') || '').toString().toLowerCase();
            const subject = ($(this).data('subject') || '').toString().toLowerCase();
            const uid = ($(this).data('uid') || '').toString().toLowerCase();
            
            if (name.includes(query) || subject.includes(query) || uid.includes(query)) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });

    // Send reply via AJAX
    $('#chat-reply-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const input = $('#chat-reply-input');
        const text = input.val().trim();
        if (text === '') return;
        
        const btn = $('#chat-reply-btn');
        const origText = btn.html();
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin"></i>');
        
        $.ajax({
            url: 'tickets.php',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(origText);
                if (res.status === 'success') {
                    window.showToast('Reply Dispatched', 'Your support response has been sent.', 'success');
                    input.val('');
                    setTimeout(() => { window.location.reload(); }, 500);
                } else {
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origText);
                window.showToast('Error', 'Failed to dispatch reply.', 'danger');
            }
        });
    });

    // Close Ticket action
    $('#btn-close-ticket').on('click', function() {
        const ticketId = $(this).data('id');
        if (!confirm('Are you sure you want to close this ticket?')) return;
        
        const btn = $(this);
        btn.prop('disabled', true);
        
        $.ajax({
            url: 'tickets.php',
            type: 'POST',
            data: { action: 'close_ticket', ticket_id: ticketId },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    window.showToast('Ticket Closed', 'The ticket has been resolved and closed.', 'success');
                    setTimeout(() => { window.location.reload(); }, 500);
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

    // Reopen Ticket action
    $('#btn-reopen-ticket').on('click', function() {
        const ticketId = $(this).data('id');
        if (!confirm('Are you sure you want to reopen this ticket?')) return;
        
        const btn = $(this);
        btn.prop('disabled', true);
        
        $.ajax({
            url: 'tickets.php',
            type: 'POST',
            data: { action: 'reopen_ticket', ticket_id: ticketId },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    window.showToast('Ticket Reopened', 'The ticket has been successfully reopened.', 'success');
                    setTimeout(() => { window.location.reload(); }, 500);
                } else {
                    btn.prop('disabled', false);
                    window.showToast('Error', res.message, 'danger');
                }
            },
            error: function() {
                btn.prop('disabled', false);
                window.showToast('Error', 'Failed to reopen ticket.', 'danger');
            }
        });
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
