<?php
require_once '../includes/admin_auth_check.php';
$page_title = "Frontend CMS | ApexBank Console";
$path_prefix = "../";
include '../includes/head.php';

// Read current CMS data
$json_path = '../includes/cms_data.json';
$cms = [];
if (file_exists($json_path)) {
    $cms = json_decode(file_get_contents($json_path), true);
}
?>

<div class="flex min-h-screen bg-[#070A11]">
    <!-- Admin Sidebar -->
    <?php include '../includes/admin-sidebar.php'; ?>
    
    <!-- Content Area -->
    <div class="flex-grow lg:pl-64 flex flex-col min-h-screen text-slate-350 bg-[#070A11]">
        <!-- Admin Header -->
        <?php include '../includes/admin-header.php'; ?>
        
        <!-- Page Body -->
        <main class="flex-grow p-4 lg:p-8 space-y-6 page-fade-in bg-[#070A11] flex flex-col lg:flex-row gap-6">
            
            <!-- Left Panel: Pages List -->
            <div class="w-full lg:w-64 bg-[#0E1626] border border-slate-900 rounded-3xl p-4 flex-shrink-0">
                <h3 class="font-display font-bold text-xs text-white uppercase tracking-wider mb-4 px-2">Manage Pages</h3>
                <nav class="space-y-1" id="cms-pages-nav">
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold bg-brand-emerald text-white transition flex items-center gap-2 cms-page-btn" data-page="home">
                        <i class="fa-solid fa-house w-4"></i> Homepage
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 cms-page-btn" data-page="about">
                        <i class="fa-solid fa-users w-4"></i> About Us
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 cms-page-btn" data-page="services">
                        <i class="fa-solid fa-coins w-4"></i> Services Page
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 cms-page-btn" data-page="features">
                        <i class="fa-solid fa-circle-nodes w-4"></i> Features Showcase
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 cms-page-btn" data-page="pricing">
                        <i class="fa-solid fa-tag w-4"></i> Pricing Tiers
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 cms-page-btn" data-page="referral">
                        <i class="fa-solid fa-gift w-4"></i> Referral Program
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 cms-page-btn" data-page="mobile_app">
                        <i class="fa-solid fa-mobile-screen w-4"></i> Mobile App
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 cms-page-btn" data-page="contact">
                        <i class="fa-solid fa-envelope w-4"></i> Contact Info
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 cms-page-btn" data-page="faq">
                        <i class="fa-solid fa-circle-question w-4"></i> FAQ Database
                    </button>
                    <button class="w-full text-left px-3 py-2 rounded-xl text-xs font-semibold hover:bg-slate-800 text-slate-400 hover:text-slate-200 transition flex items-center gap-2 cms-page-btn" data-page="blog">
                        <i class="fa-solid fa-blog w-4"></i> Blog Insights
                    </button>
                </nav>
            </div>

            <!-- Right Panel: Section Editor forms -->
            <div class="flex-grow bg-[#0E1626] border border-slate-900 rounded-3xl p-6 shadow-premium overflow-y-auto max-h-[85vh]">
                <!-- Homepage form -->
                <form id="form-cms-home" class="cms-editor-form space-y-4">
                    <input type="hidden" name="page" value="home">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Homepage Content</h3>
                    
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Hero Header Banner</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Hero Title Heading</label>
                            <input type="text" name="hero_title" value="<?php echo htmlspecialchars($cms['home']['hero_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Hero Description Paragraph</label>
                            <textarea name="hero_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['home']['hero_desc'] ?? ''); ?></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Primary CTA text</label>
                                <input type="text" name="hero_cta_primary" value="<?php echo htmlspecialchars($cms['home']['hero_cta_primary'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Secondary CTA text</label>
                                <input type="text" name="hero_cta_secondary" value="<?php echo htmlspecialchars($cms['home']['hero_cta_secondary'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                            </div>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Features Section Header</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Section Title</label>
                            <input type="text" name="features_section_title" value="<?php echo htmlspecialchars($cms['home']['features_section_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Section Description</label>
                            <textarea name="features_section_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['home']['features_section_desc'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Features Grid (3 Cards)</h4>
                        <div>
                            <label class="block text-[9px] text-slate-400 font-semibold mb-1">Feature Card 1</label>
                            <input type="text" name="feature_title_1" value="<?php echo htmlspecialchars($cms['home']['feature_title_1'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold" placeholder="Feature 1 Title">
                            <textarea name="feature_desc_1" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full mt-1.5" placeholder="Feature 1 Description"><?php echo htmlspecialchars($cms['home']['feature_desc_1'] ?? ''); ?></textarea>
                        </div>
                        <div>
                            <label class="block text-[9px] text-slate-400 font-semibold mb-1">Feature Card 2</label>
                            <input type="text" name="feature_title_2" value="<?php echo htmlspecialchars($cms['home']['feature_title_2'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold" placeholder="Feature 2 Title">
                            <textarea name="feature_desc_2" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full mt-1.5" placeholder="Feature 2 Description"><?php echo htmlspecialchars($cms['home']['feature_desc_2'] ?? ''); ?></textarea>
                        </div>
                        <div>
                            <label class="block text-[9px] text-slate-400 font-semibold mb-1">Feature Card 3</label>
                            <input type="text" name="feature_title_3" value="<?php echo htmlspecialchars($cms['home']['feature_title_3'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold" placeholder="Feature 3 Title">
                            <textarea name="feature_desc_3" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full mt-1.5" placeholder="Feature 3 Description"><?php echo htmlspecialchars($cms['home']['feature_desc_3'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-4">
                        <h4 class="font-display font-bold text-xs text-white">Client Testimonials (3 Cards)</h4>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-brand-emerald font-bold uppercase">Testimonial 1</span>
                            <textarea name="testimonial_1_quote" rows="2" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Testimonial Quote"><?php echo htmlspecialchars($cms['home']['testimonial_1_quote'] ?? ''); ?></textarea>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" name="testimonial_1_author" value="<?php echo htmlspecialchars($cms['home']['testimonial_1_author'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Author Name">
                                <input type="text" name="testimonial_1_role" value="<?php echo htmlspecialchars($cms['home']['testimonial_1_role'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Role (e.g. CEO)">
                            </div>
                            <input type="text" name="testimonial_1_author_img" value="<?php echo htmlspecialchars($cms['home']['testimonial_1_author_img'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Author Image URL">
                        </div>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-brand-blue font-bold uppercase">Testimonial 2</span>
                            <textarea name="testimonial_2_quote" rows="2" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Testimonial Quote"><?php echo htmlspecialchars($cms['home']['testimonial_2_quote'] ?? ''); ?></textarea>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" name="testimonial_2_author" value="<?php echo htmlspecialchars($cms['home']['testimonial_2_author'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Author Name">
                                <input type="text" name="testimonial_2_role" value="<?php echo htmlspecialchars($cms['home']['testimonial_2_role'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Role (e.g. Architect)">
                            </div>
                            <input type="text" name="testimonial_2_author_img" value="<?php echo htmlspecialchars($cms['home']['testimonial_2_author_img'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Author Image URL">
                        </div>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-purple-400 font-bold uppercase">Testimonial 3</span>
                            <textarea name="testimonial_3_quote" rows="2" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Testimonial Quote"><?php echo htmlspecialchars($cms['home']['testimonial_3_quote'] ?? ''); ?></textarea>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" name="testimonial_3_author" value="<?php echo htmlspecialchars($cms['home']['testimonial_3_author'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Author Name">
                                <input type="text" name="testimonial_3_role" value="<?php echo htmlspecialchars($cms['home']['testimonial_3_role'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Role">
                            </div>
                            <input type="text" name="testimonial_3_author_img" value="<?php echo htmlspecialchars($cms['home']['testimonial_3_author_img'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Author Image URL">
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Bottom Call to Action Banner</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">CTA Banner Title</label>
                            <input type="text" name="cta_banner_title" value="<?php echo htmlspecialchars($cms['home']['cta_banner_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">CTA Banner Description</label>
                            <textarea name="cta_banner_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['home']['cta_banner_desc'] ?? ''); ?></textarea>
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Button Text</label>
                            <input type="text" name="cta_banner_btn" value="<?php echo htmlspecialchars($cms['home']['cta_banner_btn'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Deploy Homepage changes</button>
                </form>

                <!-- About Us Form -->
                <form id="form-cms-about" class="cms-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="about">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">About Us Content</h3>
                    
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Header Banner</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Vision Header title</label>
                            <input type="text" name="hero_title" value="<?php echo htmlspecialchars($cms['about']['hero_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Vision Subtitle paragraph</label>
                            <textarea name="hero_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['about']['hero_desc'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Vision Section Details</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Vision Main Heading</label>
                            <input type="text" name="vision_title" value="<?php echo htmlspecialchars($cms['about']['vision_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Vision Paragraph 1</label>
                            <textarea name="vision_desc_1" rows="3" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['about']['vision_desc_1'] ?? ''); ?></textarea>
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Vision Paragraph 2</label>
                            <textarea name="vision_desc_2" rows="3" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['about']['vision_desc_2'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Milestones Stats Counters</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Founded Milestone Year</label>
                                <input type="text" name="milestone_year" value="<?php echo htmlspecialchars($cms['about']['milestone_year'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Transaction Volume Milestone</label>
                                <input type="text" name="milestone_volume" value="<?php echo htmlspecialchars($cms['about']['milestone_volume'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Countries Supported Milestone</label>
                                <input type="text" name="milestone_countries" value="<?php echo htmlspecialchars($cms['about']['milestone_countries'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Users Globally Milestone</label>
                                <input type="text" name="milestone_users" value="<?php echo htmlspecialchars($cms['about']['milestone_users'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                            </div>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Leadership Team Section</h4>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Team Header Title</label>
                                <input type="text" name="team_title" value="<?php echo htmlspecialchars($cms['about']['team_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                            </div>
                            <div>
                                <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Team Header Description</label>
                                <input type="text" name="team_desc" value="<?php echo htmlspecialchars($cms['about']['team_desc'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                            </div>
                        </div>
                        
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-brand-emerald font-bold uppercase">Member 1</span>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" name="team_member_1_name" value="<?php echo htmlspecialchars($cms['about']['team_member_1_name'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Name">
                                <input type="text" name="team_member_1_role" value="<?php echo htmlspecialchars($cms['about']['team_member_1_role'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Role (e.g. CEO)">
                            </div>
                            <input type="text" name="team_member_1_img" value="<?php echo htmlspecialchars($cms['about']['team_member_1_img'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Image URL">
                            <textarea name="team_member_1_desc" rows="2" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Brief Bio"><?php echo htmlspecialchars($cms['about']['team_member_1_desc'] ?? ''); ?></textarea>
                        </div>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-brand-blue font-bold uppercase">Member 2</span>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" name="team_member_2_name" value="<?php echo htmlspecialchars($cms['about']['team_member_2_name'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Name">
                                <input type="text" name="team_member_2_role" value="<?php echo htmlspecialchars($cms['about']['team_member_2_role'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Role (e.g. CISO)">
                            </div>
                            <input type="text" name="team_member_2_img" value="<?php echo htmlspecialchars($cms['about']['team_member_2_img'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Image URL">
                            <textarea name="team_member_2_desc" rows="2" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Brief Bio"><?php echo htmlspecialchars($cms['about']['team_member_2_desc'] ?? ''); ?></textarea>
                        </div>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-brand-cyan font-bold uppercase">Member 3</span>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" name="team_member_3_name" value="<?php echo htmlspecialchars($cms['about']['team_member_3_name'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Name">
                                <input type="text" name="team_member_3_role" value="<?php echo htmlspecialchars($cms['about']['team_member_3_role'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Role (e.g. Lead Architect)">
                            </div>
                            <input type="text" name="team_member_3_img" value="<?php echo htmlspecialchars($cms['about']['team_member_3_img'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Image URL">
                            <textarea name="team_member_3_desc" rows="2" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Brief Bio"><?php echo htmlspecialchars($cms['about']['team_member_3_desc'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Deploy About Page changes</button>
                </form>

                <!-- Services Form -->
                <form id="form-cms-services" class="cms-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="services">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Services Content</h3>
                    
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Header Banner</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Solutions Header title</label>
                            <input type="text" name="hero_title" value="<?php echo htmlspecialchars($cms['services']['hero_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Solutions Subtitle paragraph</label>
                            <textarea name="hero_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['services']['hero_desc'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white text-brand-emerald">Personal Accounts Section</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Personal Heading</label>
                            <input type="text" name="personal_title" value="<?php echo htmlspecialchars($cms['services']['personal_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Personal Description</label>
                            <textarea name="personal_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['services']['personal_desc'] ?? ''); ?></textarea>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div>
                                <label class="block text-[9px] text-slate-400">Feature Item 1</label>
                                <input type="text" name="personal_feat_1" value="<?php echo htmlspecialchars($cms['services']['personal_feat_1'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-2 py-1.5 text-xs focus:outline-none w-full">
                            </div>
                            <div>
                                <label class="block text-[9px] text-slate-400">Feature Item 2</label>
                                <input type="text" name="personal_feat_2" value="<?php echo htmlspecialchars($cms['services']['personal_feat_2'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-2 py-1.5 text-xs focus:outline-none w-full">
                            </div>
                            <div>
                                <label class="block text-[9px] text-slate-400">Feature Item 3</label>
                                <input type="text" name="personal_feat_3" value="<?php echo htmlspecialchars($cms['services']['personal_feat_3'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-2 py-1.5 text-xs focus:outline-none w-full">
                            </div>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white text-brand-blue">Corporate Solutions Section</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Corporate Heading</label>
                            <input type="text" name="corporate_title" value="<?php echo htmlspecialchars($cms['services']['corporate_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Corporate Description</label>
                            <textarea name="corporate_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['services']['corporate_desc'] ?? ''); ?></textarea>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div>
                                <label class="block text-[9px] text-slate-400">Feature Item 1</label>
                                <input type="text" name="corporate_feat_1" value="<?php echo htmlspecialchars($cms['services']['corporate_feat_1'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-2 py-1.5 text-xs focus:outline-none w-full">
                            </div>
                            <div>
                                <label class="block text-[9px] text-slate-400">Feature Item 2</label>
                                <input type="text" name="corporate_feat_2" value="<?php echo htmlspecialchars($cms['services']['corporate_feat_2'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-2 py-1.5 text-xs focus:outline-none w-full">
                            </div>
                            <div>
                                <label class="block text-[9px] text-slate-400">Feature Item 3</label>
                                <input type="text" name="corporate_feat_3" value="<?php echo htmlspecialchars($cms['services']['corporate_feat_3'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-2 py-1.5 text-xs focus:outline-none w-full">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Deploy Services changes</button>
                </form>

                <!-- Features Form -->
                <form id="form-cms-features" class="cms-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="features">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Features Page Content</h3>
                    
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Header Banner</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Features Header title</label>
                            <input type="text" name="hero_title" value="<?php echo htmlspecialchars($cms['features']['hero_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Features Subtitle paragraph</label>
                            <textarea name="hero_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['features']['hero_desc'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Features Cards (3 Items)</h4>
                        <div>
                            <label class="block text-[9px] text-slate-400 font-semibold mb-1">Card 1: Custom Virtual Cards</label>
                            <input type="text" name="card_1_title" value="<?php echo htmlspecialchars($cms['features']['card_1_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                            <textarea name="card_1_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full mt-1.5"><?php echo htmlspecialchars($cms['features']['card_1_desc'] ?? ''); ?></textarea>
                        </div>
                        <div>
                            <label class="block text-[9px] text-slate-400 font-semibold mb-1">Card 2: Interest Yield Calculator</label>
                            <input type="text" name="card_2_title" value="<?php echo htmlspecialchars($cms['features']['card_2_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                            <textarea name="card_2_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full mt-1.5"><?php echo htmlspecialchars($cms['features']['card_2_desc'] ?? ''); ?></textarea>
                        </div>
                        <div>
                            <label class="block text-[9px] text-slate-400 font-semibold mb-1">Card 3: 2FA Security Wizard</label>
                            <input type="text" name="card_3_title" value="<?php echo htmlspecialchars($cms['features']['card_3_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-semibold">
                            <textarea name="card_3_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full mt-1.5"><?php echo htmlspecialchars($cms['features']['card_3_desc'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Deploy Features changes</button>
                </form>

                <!-- Pricing Form -->
                <form id="form-cms-pricing" class="cms-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="pricing">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Pricing Content</h3>
                    
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Header Banner</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Pricing Header title</label>
                            <input type="text" name="hero_title" value="<?php echo htmlspecialchars($cms['pricing']['hero_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Pricing Subtitle paragraph</label>
                            <textarea name="hero_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['pricing']['hero_desc'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-4">
                        <h4 class="font-display font-bold text-xs text-white">Plan 1: Standard Tier</h4>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" name="plan_1_title" value="<?php echo htmlspecialchars($cms['pricing']['plan_1_title'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Plan Title">
                                <input type="text" name="plan_1_price" value="<?php echo htmlspecialchars($cms['pricing']['plan_1_price'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Price (e.g. $0)">
                            </div>
                            <input type="text" name="plan_1_desc" value="<?php echo htmlspecialchars($cms['pricing']['plan_1_desc'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Brief Description">
                            <div class="space-y-1">
                                <label class="block text-[8px] text-slate-400 uppercase">Features Checklist Items</label>
                                <input type="text" name="plan_1_feat_1" value="<?php echo htmlspecialchars($cms['pricing']['plan_1_feat_1'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 1">
                                <input type="text" name="plan_1_feat_2" value="<?php echo htmlspecialchars($cms['pricing']['plan_1_feat_2'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 2">
                                <input type="text" name="plan_1_feat_3" value="<?php echo htmlspecialchars($cms['pricing']['plan_1_feat_3'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 3">
                                <input type="text" name="plan_1_feat_4" value="<?php echo htmlspecialchars($cms['pricing']['plan_1_feat_4'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 4 (crossed out)">
                                <input type="text" name="plan_1_feat_5" value="<?php echo htmlspecialchars($cms['pricing']['plan_1_feat_5'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 5 (crossed out)">
                            </div>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-4">
                        <h4 class="font-display font-bold text-xs text-white">Plan 2: Premium Tier</h4>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <div class="grid grid-cols-3 gap-2">
                                <input type="text" name="plan_2_title" value="<?php echo htmlspecialchars($cms['pricing']['plan_2_title'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-2 text-xs focus:outline-none w-full" placeholder="Plan Title">
                                <input type="text" name="plan_2_price" value="<?php echo htmlspecialchars($cms['pricing']['plan_2_price'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-2 text-xs focus:outline-none w-full" placeholder="Price Monthly (e.g. $9.99)">
                                <input type="text" name="plan_2_price_yearly" value="<?php echo htmlspecialchars($cms['pricing']['plan_2_price_yearly'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-2 text-xs focus:outline-none w-full" placeholder="Price Yearly (e.g. $7.99)">
                            </div>
                            <input type="text" name="plan_2_desc" value="<?php echo htmlspecialchars($cms['pricing']['plan_2_desc'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Brief Description">
                            <div class="space-y-1">
                                <label class="block text-[8px] text-slate-400 uppercase">Features Checklist Items</label>
                                <input type="text" name="plan_2_feat_1" value="<?php echo htmlspecialchars($cms['pricing']['plan_2_feat_1'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 1">
                                <input type="text" name="plan_2_feat_2" value="<?php echo htmlspecialchars($cms['pricing']['plan_2_feat_2'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 2">
                                <input type="text" name="plan_2_feat_3" value="<?php echo htmlspecialchars($cms['pricing']['plan_2_feat_3'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 3">
                                <input type="text" name="plan_2_feat_4" value="<?php echo htmlspecialchars($cms['pricing']['plan_2_feat_4'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 4">
                                <input type="text" name="plan_2_feat_5" value="<?php echo htmlspecialchars($cms['pricing']['plan_2_feat_5'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 5 (crossed out)">
                            </div>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-4">
                        <h4 class="font-display font-bold text-xs text-white">Plan 3: Ultimate Tier</h4>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <div class="grid grid-cols-3 gap-2">
                                <input type="text" name="plan_3_title" value="<?php echo htmlspecialchars($cms['pricing']['plan_3_title'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-2 text-xs focus:outline-none w-full" placeholder="Plan Title">
                                <input type="text" name="plan_3_price" value="<?php echo htmlspecialchars($cms['pricing']['plan_3_price'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-2 text-xs focus:outline-none w-full" placeholder="Price Monthly (e.g. $24.99)">
                                <input type="text" name="plan_3_price_yearly" value="<?php echo htmlspecialchars($cms['pricing']['plan_3_price_yearly'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-2 text-xs focus:outline-none w-full" placeholder="Price Yearly (e.g. $19.99)">
                            </div>
                            <input type="text" name="plan_3_desc" value="<?php echo htmlspecialchars($cms['pricing']['plan_3_desc'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full" placeholder="Brief Description">
                            <div class="space-y-1">
                                <label class="block text-[8px] text-slate-400 uppercase">Features Checklist Items</label>
                                <input type="text" name="plan_3_feat_1" value="<?php echo htmlspecialchars($cms['pricing']['plan_3_feat_1'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 1">
                                <input type="text" name="plan_3_feat_2" value="<?php echo htmlspecialchars($cms['pricing']['plan_3_feat_2'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 2">
                                <input type="text" name="plan_3_feat_3" value="<?php echo htmlspecialchars($cms['pricing']['plan_3_feat_3'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 3">
                                <input type="text" name="plan_3_feat_4" value="<?php echo htmlspecialchars($cms['pricing']['plan_3_feat_4'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 4">
                                <input type="text" name="plan_3_feat_5" value="<?php echo htmlspecialchars($cms['pricing']['plan_3_feat_5'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full" placeholder="Feature 5">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Deploy Pricing plans changes</button>
                </form>

                <!-- Referral Form -->
                <form id="form-cms-referral" class="cms-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="referral">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Referral Program Content</h3>
                    
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Header Banner</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Referral Header title</label>
                            <input type="text" name="hero_title" value="<?php echo htmlspecialchars($cms['referral']['hero_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Referral Subtitle paragraph</label>
                            <textarea name="hero_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['referral']['hero_desc'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">How it works Steps (3 Cards)</h4>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-brand-emerald font-bold uppercase">Step 1</span>
                            <input type="text" name="step_1_title" value="<?php echo htmlspecialchars($cms['referral']['step_1_title'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Step 1 Title">
                            <textarea name="step_1_desc" rows="2" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Step 1 Description"><?php echo htmlspecialchars($cms['referral']['step_1_desc'] ?? ''); ?></textarea>
                        </div>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-brand-blue font-bold uppercase">Step 2</span>
                            <input type="text" name="step_2_title" value="<?php echo htmlspecialchars($cms['referral']['step_2_title'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Step 2 Title">
                            <textarea name="step_2_desc" rows="2" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Step 2 Description"><?php echo htmlspecialchars($cms['referral']['step_2_desc'] ?? ''); ?></textarea>
                        </div>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-brand-cyan font-bold uppercase">Step 3</span>
                            <input type="text" name="step_3_title" value="<?php echo htmlspecialchars($cms['referral']['step_3_title'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Step 3 Title">
                            <textarea name="step_3_desc" rows="2" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Step 3 Description"><?php echo htmlspecialchars($cms['referral']['step_3_desc'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Deploy Referral changes</button>
                </form>

                <!-- Mobile App Form -->
                <form id="form-cms-mobile_app" class="cms-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="mobile_app">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Mobile App Content</h3>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Mobile App Header title</label>
                        <input type="text" name="hero_title" value="<?php echo htmlspecialchars($cms['mobile_app']['hero_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                    </div>
                    <div>
                        <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Mobile App Subtitle paragraph</label>
                        <textarea name="hero_desc" rows="3" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['mobile_app']['hero_desc'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Deploy App Showcase changes</button>
                </form>

                <!-- Contact Form -->
                <form id="form-cms-contact" class="cms-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="contact">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Contact Details</h3>
                    
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Header Banner</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Support Portal title</label>
                            <input type="text" name="hero_title" value="<?php echo htmlspecialchars($cms['contact']['hero_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Support Subtitle paragraph</label>
                            <textarea name="hero_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['contact']['hero_desc'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    
                    <hr class="border-slate-800 my-4">
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Support Channels</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Support Phone Number</label>
                            <input type="text" name="phone" value="<?php echo htmlspecialchars($cms['contact']['phone'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Support Email Address</label>
                            <input type="text" name="email" value="<?php echo htmlspecialchars($cms['contact']['email'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full font-mono">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Global HQ Address</label>
                            <input type="text" name="address" value="<?php echo htmlspecialchars($cms['contact']['address'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Deploy Contact Info changes</button>
                </form>

                <!-- FAQ Form -->
                <form id="form-cms-faq" class="cms-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="faq">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">FAQ Page Database</h3>
                    
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Header Banner</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">FAQ Title Heading</label>
                            <input type="text" name="hero_title" value="<?php echo htmlspecialchars($cms['faq']['hero_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">FAQ Subtitle Paragraph</label>
                            <textarea name="hero_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['faq']['hero_desc'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-4">
                        <h4 class="font-display font-bold text-xs text-white">Questions & Answers (4 Accordion Items)</h4>
                        
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-brand-emerald font-bold uppercase">Item 1</span>
                            <input type="text" name="faq_q1" value="<?php echo htmlspecialchars($cms['faq']['faq_q1'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Question">
                            <textarea name="faq_a1" rows="3" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Answer"><?php echo htmlspecialchars($cms['faq']['faq_a1'] ?? ''); ?></textarea>
                        </div>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-brand-blue font-bold uppercase">Item 2</span>
                            <input type="text" name="faq_q2" value="<?php echo htmlspecialchars($cms['faq']['faq_q2'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Question">
                            <textarea name="faq_a2" rows="3" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Answer"><?php echo htmlspecialchars($cms['faq']['faq_a2'] ?? ''); ?></textarea>
                        </div>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-brand-cyan font-bold uppercase">Item 3</span>
                            <input type="text" name="faq_q3" value="<?php echo htmlspecialchars($cms['faq']['faq_q3'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Question">
                            <textarea name="faq_a3" rows="3" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Answer"><?php echo htmlspecialchars($cms['faq']['faq_a3'] ?? ''); ?></textarea>
                        </div>
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-2">
                            <span class="text-[9px] text-purple-400 font-bold uppercase">Item 4</span>
                            <input type="text" name="faq_q4" value="<?php echo htmlspecialchars($cms['faq']['faq_q4'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Question">
                            <textarea name="faq_a4" rows="3" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-3 py-1.5 text-xs focus:outline-none w-full" placeholder="Answer"><?php echo htmlspecialchars($cms['faq']['faq_a4'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Deploy FAQ database changes</button>
                </form>

                <!-- Blog Form -->
                <form id="form-cms-blog" class="cms-editor-form space-y-4 hidden">
                    <input type="hidden" name="page" value="blog">
                    <h3 class="font-display font-bold text-sm text-white border-b border-slate-900 pb-2">Insights Blog Posts</h3>
                    
                    <div class="space-y-3">
                        <h4 class="font-display font-bold text-xs text-white">Header Banner</h4>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Blog Page Title</label>
                            <input type="text" name="hero_title" value="<?php echo htmlspecialchars($cms['blog']['hero_title'] ?? ''); ?>" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-400 mb-1 uppercase font-semibold">Blog Page Description</label>
                            <textarea name="hero_desc" rows="2" class="bg-[#070A11] border border-slate-800 text-white rounded-lg px-3 py-2 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['blog']['hero_desc'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <hr class="border-slate-800 my-4">
                    <div class="space-y-5">
                        <h4 class="font-display font-bold text-xs text-white">Articles Database (3 Posts)</h4>
                        
                        <!-- Post 0 -->
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-3">
                            <span class="text-[9px] text-brand-emerald font-bold uppercase">Article Post 1 (id=0)</span>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[8px] text-slate-400">Post Title</label>
                                    <input type="text" name="post_0_title" value="<?php echo htmlspecialchars($cms['blog']['post_0_title'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                                <div>
                                    <label class="block text-[8px] text-slate-400">Category Tag</label>
                                    <input type="text" name="post_0_category" value="<?php echo htmlspecialchars($cms['blog']['post_0_category'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[8px] text-slate-400">Author Name</label>
                                    <input type="text" name="post_0_author" value="<?php echo htmlspecialchars($cms['blog']['post_0_author'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                                <div>
                                    <label class="block text-[8px] text-slate-400">Publish Date</label>
                                    <input type="text" name="post_0_date" value="<?php echo htmlspecialchars($cms['blog']['post_0_date'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[8px] text-slate-400">Read Time (e.g. 5 min read)</label>
                                    <input type="text" name="post_0_read_time" value="<?php echo htmlspecialchars($cms['blog']['post_0_read_time'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                                <div>
                                    <label class="block text-[8px] text-slate-400">Author Image URL</label>
                                    <input type="text" name="post_0_author_img" value="<?php echo htmlspecialchars($cms['blog']['post_0_author_img'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[8px] text-slate-400">Post Hero Image URL</label>
                                <input type="text" name="post_0_image" value="<?php echo htmlspecialchars($cms['blog']['post_0_image'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                            </div>
                            <div>
                                <label class="block text-[8px] text-slate-400">Short Summary Description</label>
                                <textarea name="post_0_desc" rows="2" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['blog']['post_0_desc'] ?? ''); ?></textarea>
                            </div>
                            <div>
                                <label class="block text-[8px] text-slate-400">Full Content (Supports HTML tags like &lt;h3&gt;, &lt;p&gt;, &lt;blockquote&gt;)</label>
                                <textarea name="post_0_content" rows="6" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs font-mono focus:outline-none w-full"><?php echo htmlspecialchars($cms['blog']['post_0_content'] ?? ''); ?></textarea>
                            </div>
                        </div>

                        <!-- Post 1 -->
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-3">
                            <span class="text-[9px] text-brand-blue font-bold uppercase">Article Post 2 (id=1)</span>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[8px] text-slate-400">Post Title</label>
                                    <input type="text" name="post_1_title" value="<?php echo htmlspecialchars($cms['blog']['post_1_title'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                                <div>
                                    <label class="block text-[8px] text-slate-400">Category Tag</label>
                                    <input type="text" name="post_1_category" value="<?php echo htmlspecialchars($cms['blog']['post_1_category'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[8px] text-slate-400">Author Name</label>
                                    <input type="text" name="post_1_author" value="<?php echo htmlspecialchars($cms['blog']['post_1_author'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                                <div>
                                    <label class="block text-[8px] text-slate-400">Publish Date</label>
                                    <input type="text" name="post_1_date" value="<?php echo htmlspecialchars($cms['blog']['post_1_date'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[8px] text-slate-400">Read Time (e.g. 3 min read)</label>
                                    <input type="text" name="post_1_read_time" value="<?php echo htmlspecialchars($cms['blog']['post_1_read_time'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                                <div>
                                    <label class="block text-[8px] text-slate-400">Author Image URL</label>
                                    <input type="text" name="post_1_author_img" value="<?php echo htmlspecialchars($cms['blog']['post_1_author_img'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[8px] text-slate-400">Post Hero Image URL</label>
                                <input type="text" name="post_1_image" value="<?php echo htmlspecialchars($cms['blog']['post_1_image'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                            </div>
                            <div>
                                <label class="block text-[8px] text-slate-400">Short Summary Description</label>
                                <textarea name="post_1_desc" rows="2" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['blog']['post_1_desc'] ?? ''); ?></textarea>
                            </div>
                            <div>
                                <label class="block text-[8px] text-slate-400">Full Content (Supports HTML tags like &lt;h3&gt;, &lt;p&gt;, &lt;blockquote&gt;)</label>
                                <textarea name="post_1_content" rows="6" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs font-mono focus:outline-none w-full"><?php echo htmlspecialchars($cms['blog']['post_1_content'] ?? ''); ?></textarea>
                            </div>
                        </div>

                        <!-- Post 2 -->
                        <div class="bg-[#070A11] p-3 rounded-xl border border-slate-800/80 space-y-3">
                            <span class="text-[9px] text-purple-400 font-bold uppercase">Article Post 3 (id=2)</span>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[8px] text-slate-400">Post Title</label>
                                    <input type="text" name="post_2_title" value="<?php echo htmlspecialchars($cms['blog']['post_2_title'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                                <div>
                                    <label class="block text-[8px] text-slate-400">Category Tag</label>
                                    <input type="text" name="post_2_category" value="<?php echo htmlspecialchars($cms['blog']['post_2_category'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[8px] text-slate-400">Author Name</label>
                                    <input type="text" name="post_2_author" value="<?php echo htmlspecialchars($cms['blog']['post_2_author'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                                <div>
                                    <label class="block text-[8px] text-slate-400">Publish Date</label>
                                    <input type="text" name="post_2_date" value="<?php echo htmlspecialchars($cms['blog']['post_2_date'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[8px] text-slate-400">Read Time (e.g. 7 min read)</label>
                                    <input type="text" name="post_2_read_time" value="<?php echo htmlspecialchars($cms['blog']['post_2_read_time'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                                <div>
                                    <label class="block text-[8px] text-slate-400">Author Image URL</label>
                                    <input type="text" name="post_2_author_img" value="<?php echo htmlspecialchars($cms['blog']['post_2_author_img'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[8px] text-slate-400">Post Hero Image URL</label>
                                <input type="text" name="post_2_image" value="<?php echo htmlspecialchars($cms['blog']['post_2_image'] ?? ''); ?>" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full">
                            </div>
                            <div>
                                <label class="block text-[8px] text-slate-400">Short Summary Description</label>
                                <textarea name="post_2_desc" rows="2" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs focus:outline-none w-full"><?php echo htmlspecialchars($cms['blog']['post_2_desc'] ?? ''); ?></textarea>
                            </div>
                            <div>
                                <label class="block text-[8px] text-slate-400">Full Content (Supports HTML tags like &lt;h3&gt;, &lt;p&gt;, &lt;blockquote&gt;)</label>
                                <textarea name="post_2_content" rows="6" class="bg-[#0E1626] border border-slate-800 text-white rounded-lg px-2 py-1 text-xs font-mono focus:outline-none w-full"><?php echo htmlspecialchars($cms['blog']['post_2_content'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="bg-brand-emerald text-white px-5 py-2.5 rounded-xl text-xs font-semibold hover:bg-emerald-600 transition shadow-md w-full">Deploy Insights Blog changes</button>
                </form>
            </div>
        </main>
    </div>
</div>

<!-- CMS AJAX forms submit script -->
<script>
$(document).ready(function() {
    // Navigation
    $('.cms-page-btn').on('click', function() {
        const page = $(this).data('page');
        
        // Navigation toggle
        $('.cms-page-btn').removeClass('bg-brand-emerald text-white').addClass('text-slate-400 hover:bg-slate-800 hover:text-slate-200');
        $(this).addClass('bg-brand-emerald text-white').removeClass('text-slate-400 hover:bg-slate-800 hover:text-slate-200');
        
        // Form panels toggle
        $('.cms-editor-form').addClass('hidden');
        $(`#form-cms-${page}`).removeClass('hidden');
    });

    // Form submit AJAX trigger
    $('.cms-editor-form').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const submitBtn = form.find('[type="submit"]');
        const originalHtml = submitBtn.html();
        
        submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner animate-spin mr-1"></i> Deploying...');
        
        $.ajax({
            url: 'save_cms.php',
            type: 'POST',
            data: form.serialize(),
            success: function(response) {
                submitBtn.prop('disabled', false).html(originalHtml);
                if (response.status === 'success') {
                    window.showToast('Variables Deployed', response.message, 'success');
                } else {
                    window.showToast('Deploy Failed', response.message, 'danger');
                }
            },
            error: function() {
                submitBtn.prop('disabled', false).html(originalHtml);
                window.showToast('API Error', 'Failed to communicate with CMS save controller.', 'danger');
            }
        });
    });
});
</script>

<script src="../assets/js/app.js"></script>
</body>
</html>
