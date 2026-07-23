<?php
// Load dynamic CMS variables
$json_path = 'includes/cms_data.json';
$cms = [];
if (file_exists($json_path)) {
    $cms = json_decode(file_get_contents($json_path), true);
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id < 0 || $id > 2) {
    $id = 0;
}

$title = $cms['blog']["post_{$id}_title"] ?? "Securing multi-currency digital wallets against bots";
$category = $cms['blog']["post_{$id}_category"] ?? "Security";
$image = $cms['blog']["post_{$id}_image"] ?? "https://images.unsplash.com/photo-1559526324-4b87b5e36e44?q=80&w=1200&auto=format&fit=crop";
$author = $cms['blog']["post_{$id}_author"] ?? "David Mercer";
$author_img = $cms['blog']["post_{$id}_author_img"] ?? "https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=150&auto=format&fit=crop";
$date = $cms['blog']["post_{$id}_date"] ?? "May 24, 2026";
$read_time = $cms['blog']["post_{$id}_read_time"] ?? "5 min read";
$content = $cms['blog']["post_{$id}_content"] ?? "";

$page_title = "$title | ApexBank Blog";
include 'includes/head.php';
include 'includes/header.php';
?>

<!-- Article Layout -->
<section class="py-16 max-w-4xl mx-auto px-4">
    <div class="space-y-6 page-fade-in">
        <div class="space-y-3">
            <span class="text-xs font-semibold text-brand-emerald bg-emerald-500/10 px-3 py-1 rounded-full uppercase"><?php echo htmlspecialchars($category); ?></span>
            <h1 class="font-display font-extrabold text-2xl sm:text-4xl text-brand-primary dark:text-white leading-tight">
                <?php echo htmlspecialchars($title); ?>
            </h1>
            <div class="flex items-center gap-3 text-xs text-slate-400">
                <img src="<?php echo htmlspecialchars($author_img); ?>" class="w-8 h-8 rounded-full object-cover" alt="Author">
                <span>By <?php echo htmlspecialchars($author); ?></span>
                <span>•</span>
                <span><?php echo htmlspecialchars($date); ?></span>
                <span>•</span>
                <span><?php echo htmlspecialchars($read_time); ?></span>
            </div>
        </div>

        <img src="<?php echo htmlspecialchars($image); ?>" class="w-full h-80 object-cover rounded-3xl" alt="Post Hero">

        <!-- Article Content -->
        <div class="prose dark:prose-invert max-w-none text-sm text-slate-600 dark:text-slate-350 space-y-6 leading-relaxed">
            <?php 
            if (!empty($content)) {
                // If it looks like HTML, print it. Otherwise nl2br it.
                if (strpos($content, '<p>') !== false || strpos($content, '<h3>') !== false) {
                    echo $content;
                } else {
                    echo nl2br(htmlspecialchars($content));
                }
            } else {
                echo "<p>No content provided for this blog post.</p>";
            }
            ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
