<?php
/**
 * Template Name: PWS Services (Bangladesh)
 *
 * Robust, high-converting services and quotation template for Properway Solution.
 * Tailored for Bangladesh business context: BDT pricing (৳), local payment integrations,
 * NBR VAT/Tax alignment, direct WhatsApp connectivity, interactive quotation estimator,
 * and seamless storage of quote requests into Blog Pro's contact management system (CPT blogpro_contact).
 *
 * @package Blog_Pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$status = function_exists( 'blogpro_contact_form_status' ) ? blogpro_contact_form_status() : '';
?>

<div class="bg-white text-slate-800 antialiased">

	<!-- Submission Status Notice -->
	<?php if ( 'success' === $status ) : ?>
		<div class="max-w-7xl mx-auto px-4 pt-6">
			<div class="p-5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-start gap-3 shadow-xs">
				<span class="text-2xl leading-none">✅</span>
				<div>
					<h3 class="font-bold text-base text-emerald-900"><?php esc_html_e( 'Quotation Request Submitted Successfully!', 'blog-pro' ); ?></h3>
					<p class="mt-1 text-sm text-emerald-700">
						<?php esc_html_e( 'ধন্যবাদ! আপনার সার্ভিস কোটেশন রিকোয়েস্ট সফলভাবে জমা হয়েছে। আমাদের টিম খুব দ্রুত (২-৪ ঘণ্টার মধ্যে) আপনার ফোন বা WhatsApp-এ যোগাযোগ করবে।', 'blog-pro' ); ?>
					</p>
				</div>
			</div>
		</div>
	<?php elseif ( 'error' === $status ) : ?>
		<div class="max-w-7xl mx-auto px-4 pt-6">
			<div class="p-5 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl flex items-start gap-3 shadow-xs">
				<span class="text-2xl leading-none">⚠️</span>
				<div>
					<h3 class="font-bold text-base text-rose-900"><?php esc_html_e( 'Submission Error', 'blog-pro' ); ?></h3>
					<p class="mt-1 text-sm text-rose-700">
						<?php esc_html_e( 'অনুরোধ প্রক্রিয়া করতে সমস্যা হয়েছে। অনুগ্রহ করে আপনার নাম, মোবাইল নম্বর এবং প্রয়োজনীয় বিবরণ সঠিকভাবে পূরণ করে আবার চেষ্টা করুন।', 'blog-pro' ); ?>
					</p>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<!-- Hero Section -->
	<section class="relative overflow-hidden bg-linear-to-b from-slate-50/80 via-white to-white py-14 sm:py-20">
		<div class="absolute inset-0 -z-10 pointer-events-none">
			<div class="absolute -top-24 -left-24 h-96 w-96 rounded-full bg-indigo-100/60 blur-3xl"></div>
			<div class="absolute top-16 -right-20 h-96 w-96 rounded-full bg-purple-100/60 blur-3xl"></div>
		</div>

		<div class="mx-auto max-w-7xl px-4 sm:px-6">
			<div class="grid lg:grid-cols-12 gap-12 items-center">
				<div class="lg:col-span-7">
					<div class="inline-flex items-center gap-2 rounded-full bg-indigo-50 border border-indigo-100 px-3.5 py-1.5 text-xs sm:text-sm font-semibold text-indigo-700">
						<span class="h-2 w-2 rounded-full bg-indigo-600 animate-pulse"></span>
						<?php esc_html_e( '🇧🇩 Trusted IT & Business Software Partner in Bangladesh', 'blog-pro' ); ?>
					</div>

					<h1 class="mt-5 text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight text-slate-900 leading-tight">
						<?php esc_html_e( 'Professional IT, Tally Prime & Custom Software Solutions for BD Businesses', 'blog-pro' ); ?>
					</h1>

					<p class="mt-5 text-base sm:text-lg text-slate-600 max-w-2xl leading-relaxed">
						<?php esc_html_e( 'Empower your company with genuine Tally Prime licensing, custom web & e-commerce applications, and automated ERP solutions built specifically for trade, manufacturing, and growing businesses across Bangladesh.', 'blog-pro' ); ?>
					</p>

					<div class="mt-8 flex flex-wrap gap-4">
						<a href="#quote-form" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-6 py-3.5 text-sm sm:text-base font-bold text-white shadow-md hover:bg-indigo-700 hover:shadow-lg transition-all duration-200">
							<?php esc_html_e( 'Request Free Quotation ৳', 'blog-pro' ); ?>
						</a>
						<a href="https://wa.me/+8801829419736" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 rounded-xl border border-emerald-500 bg-emerald-50 px-6 py-3.5 text-sm sm:text-base font-bold text-emerald-800 hover:bg-emerald-100 transition-all duration-200">
							<span class="text-lg">💬</span> <?php esc_html_e( 'Chat on WhatsApp', 'blog-pro' ); ?>
						</a>
						<a href="#services" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-3.5 text-sm sm:text-base font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
							<?php esc_html_e( 'Explore Services', 'blog-pro' ); ?>
						</a>
					</div>

					<!-- Trust Badges -->
					<div class="mt-10 grid grid-cols-2 sm:grid-cols-4 gap-4">
						<div class="rounded-2xl border border-slate-100 bg-white/80 p-4 shadow-xs">
							<div class="text-indigo-600 font-black text-xl">2-4 Hours</div>
							<div class="text-xs text-slate-500 mt-1"><?php esc_html_e( 'Fast Quote Response', 'blog-pro' ); ?></div>
						</div>
						<div class="rounded-2xl border border-slate-100 bg-white/80 p-4 shadow-xs">
							<div class="text-indigo-600 font-black text-xl">500+</div>
							<div class="text-xs text-slate-500 mt-1"><?php esc_html_e( 'BD Clients Served', 'blog-pro' ); ?></div>
						</div>
						<div class="rounded-2xl border border-slate-100 bg-white/80 p-4 shadow-xs">
							<div class="text-indigo-600 font-black text-xl">100%</div>
							<div class="text-xs text-slate-500 mt-1"><?php esc_html_e( 'Genuine Licensing', 'blog-pro' ); ?></div>
						</div>
						<div class="rounded-2xl border border-slate-100 bg-white/80 p-4 shadow-xs">
							<div class="text-indigo-600 font-black text-xl">NBR VAT</div>
							<div class="text-xs text-slate-500 mt-1"><?php esc_html_e( 'Tax Compliant Setup', 'blog-pro' ); ?></div>
						</div>
					</div>
				</div>

				<!-- Quick Hero Quotation Request Card -->
				<div class="lg:col-span-5">
					<div class="rounded-3xl border border-slate-200 bg-white shadow-xl p-6 sm:p-8 relative">
						<div class="absolute -top-3.5 right-6 bg-indigo-600 text-white text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider shadow-xs">
							<?php esc_html_e( 'Instant Request', 'blog-pro' ); ?>
						</div>
						<h2 class="text-xl font-bold text-slate-900"><?php esc_html_e( 'Get an Instant Service Quote', 'blog-pro' ); ?></h2>
						<p class="mt-1.5 text-sm text-slate-500"><?php esc_html_e( 'Share your requirement and get a tailored estimate within hours.', 'blog-pro' ); ?></p>

						<form class="mt-6 space-y-4" method="post" action="">
							<?php wp_nonce_field( 'blogpro_contact', 'blogpro_contact_nonce' ); ?>
							<input type="hidden" name="blogpro_contact_submit" value="1">
							<input type="hidden" name="is_quotation" value="1">

							<p class="hidden" aria-hidden="true">
								<label for="hero_website_url"><?php esc_html_e( 'Leave this empty', 'blog-pro' ); ?></label>
								<input type="text" id="hero_website_url" name="website_url" tabindex="-1" autocomplete="off">
							</p>

							<div>
								<label for="hero_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
									<?php esc_html_e( 'Full Name / Company Representative *', 'blog-pro' ); ?>
								</label>
								<input type="text" id="hero_name" name="name" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all placeholder:text-slate-400" placeholder="e.g. Tanvir Ahmed">
							</div>

							<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
								<div>
									<label for="hero_phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
										<?php esc_html_e( 'Mobile / WhatsApp *', 'blog-pro' ); ?>
									</label>
									<input type="tel" id="hero_phone" name="phone" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all placeholder:text-slate-400" placeholder="017XXXXXXXX">
								</div>
								<div>
									<label for="hero_email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
										<?php esc_html_e( 'Email Address *', 'blog-pro' ); ?>
									</label>
									<input type="email" id="hero_email" name="email" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all placeholder:text-slate-400" placeholder="tanvir@company.com">
								</div>
							</div>

							<div>
								<label for="hero_service" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
									<?php esc_html_e( 'Service Required *', 'blog-pro' ); ?>
								</label>
								<select id="hero_service" name="service" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all bg-white text-slate-800">
									<option value="Tally Prime Licensing & Support"><?php esc_html_e( 'Tally Prime Licensing & Setup (Bangladesh)', 'blog-pro' ); ?></option>
									<option value="Custom Web Development"><?php esc_html_e( 'Custom Web & E-Commerce Development (bKash/Nagad/SSL)', 'blog-pro' ); ?></option>
									<option value="Custom Business Software / ERP"><?php esc_html_e( 'Custom ERP / Inventory / POS Software', 'blog-pro' ); ?></option>
									<option value="BDIX Cloud Hosting & Corporate Email"><?php esc_html_e( 'BDIX Cloud Hosting & Domain/Email', 'blog-pro' ); ?></option>
									<option value="Annual Maintenance & Support (AMC)"><?php esc_html_e( 'Annual Maintenance & Support Contract (AMC)', 'blog-pro' ); ?></option>
									<option value="Digital Marketing & Local SEO"><?php esc_html_e( 'Digital Marketing & Google Ranking in BD', 'blog-pro' ); ?></option>
									<option value="Other Consulting"><?php esc_html_e( 'Other Consultation', 'blog-pro' ); ?></option>
								</select>
							</div>

							<div>
								<label for="hero_message" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
									<?php esc_html_e( 'Brief Requirements (Optional)', 'blog-pro' ); ?>
								</label>
								<textarea id="hero_message" name="message" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all placeholder:text-slate-400" placeholder="Mention users count, branch locations, or specific features..."></textarea>
							</div>

							<button type="submit" class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-indigo-700 active:scale-98 transition-all duration-200 cursor-pointer">
								<?php esc_html_e( 'Submit Quote Request →', 'blog-pro' ); ?>
							</button>

							<p class="text-center text-xs text-slate-500">
								🔒 <?php esc_html_e( 'Data stored securely. We never spam or share your contact.', 'blog-pro' ); ?>
							</p>
						</form>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- Services Grid Section -->
	<section id="services" class="mx-auto max-w-7xl px-4 py-16 sm:py-20 border-t border-slate-100">
		<div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
			<div>
				<p class="text-xs font-bold uppercase tracking-wider text-indigo-600"><?php esc_html_e( 'What We Deliver', 'blog-pro' ); ?></p>
				<h2 class="mt-2 text-3xl sm:text-4xl font-black tracking-tight text-slate-900">
					<?php esc_html_e( 'Tailored Services Built for the Bangladesh Market', 'blog-pro' ); ?>
				</h2>
			</div>
			<p class="text-sm text-slate-600 max-w-md">
				<?php esc_html_e( 'Whether you need official Tally Prime software, a high-converting WooCommerce storefront, or customized business automation, we provide full local support in Dhaka and across Bangladesh.', 'blog-pro' ); ?>
			</p>
		</div>

		<div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-3 gap-6">

			<!-- Service 1: Tally Prime -->
			<div class="rounded-3xl border border-slate-200 bg-white p-7 hover:border-indigo-300 hover:shadow-md transition-all flex flex-col justify-between">
				<div>
					<div class="flex items-center justify-between">
						<span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
							★ <?php esc_html_e( 'Authorized Support', 'blog-pro' ); ?>
						</span>
						<span class="text-3xl">🧾</span>
					</div>
					<h3 class="mt-4 text-xl font-bold text-slate-900"><?php esc_html_e( 'Tally Prime Solutions', 'blog-pro' ); ?></h3>
					<p class="mt-2 text-sm text-slate-600 leading-relaxed">
						<?php esc_html_e( 'Official licensing, NBR-compliant VAT configuration, customized invoice formats, automated backup policies, and full data migration from Tally.ERP 9 or Excel.', 'blog-pro' ); ?>
					</p>

					<ul class="mt-5 space-y-2.5 text-sm text-slate-600">
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Single-user & Multi-user Gold licensing', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'NBR VAT, Tax & Mushak report customization', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'On-site & remote staff training in BD', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Multi-branch cloud data synchronization', 'blog-pro' ); ?>
						</li>
					</ul>
				</div>

				<div class="mt-7 pt-4 border-t border-slate-100 flex items-center justify-between">
					<div class="text-xs text-slate-500 font-medium"><?php esc_html_e( 'Starting from', 'blog-pro' ); ?> <span class="text-base font-bold text-indigo-600">৳18,500</span></div>
					<button type="button" onclick="selectServiceForQuote('Tally Prime Licensing & Setup')" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 transition-colors cursor-pointer">
						<?php esc_html_e( 'Get Quote →', 'blog-pro' ); ?>
					</button>
				</div>
			</div>

			<!-- Service 2: Web & E-Commerce -->
			<div class="rounded-3xl border border-slate-200 bg-white p-7 hover:border-indigo-300 hover:shadow-md transition-all flex flex-col justify-between">
				<div>
					<div class="flex items-center justify-between">
						<span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
							⚡ <?php esc_html_e( 'BDIX Optimized', 'blog-pro' ); ?>
						</span>
						<span class="text-3xl">💻</span>
					</div>
					<h3 class="mt-4 text-xl font-bold text-slate-900"><?php esc_html_e( 'Web & E-Commerce Development', 'blog-pro' ); ?></h3>
					<p class="mt-2 text-sm text-slate-600 leading-relaxed">
						<?php esc_html_e( 'Modern WordPress, WooCommerce, and Next.js/Laravel websites with seamless bKash, Nagad, Rocket, SSLCommerz, and Pathao/Steadfast courier integrations.', 'blog-pro' ); ?>
					</p>

					<ul class="mt-5 space-y-2.5 text-sm text-slate-600">
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'bKash, Nagad, SSLCommerz payment gateways', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Steadfast & Pathao automated parcel dispatch', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Sub-second load time & Core Web Vitals 95+', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Mobile-first responsive UX for BD shoppers', 'blog-pro' ); ?>
						</li>
					</ul>
				</div>

				<div class="mt-7 pt-4 border-t border-slate-100 flex items-center justify-between">
					<div class="text-xs text-slate-500 font-medium"><?php esc_html_e( 'Starting from', 'blog-pro' ); ?> <span class="text-base font-bold text-indigo-600">৳25,000</span></div>
					<button type="button" onclick="selectServiceForQuote('Custom Web Development')" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 transition-colors cursor-pointer">
						<?php esc_html_e( 'Get Quote →', 'blog-pro' ); ?>
					</button>
				</div>
			</div>

			<!-- Service 3: Custom Business Software / ERP -->
			<div class="rounded-3xl border border-slate-200 bg-white p-7 hover:border-indigo-300 hover:shadow-md transition-all flex flex-col justify-between">
				<div>
					<div class="flex items-center justify-between">
						<span class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 px-3 py-1 text-xs font-semibold text-purple-700">
							⚙️ <?php esc_html_e( 'Custom ERP / MIS', 'blog-pro' ); ?>
						</span>
						<span class="text-3xl">📊</span>
					</div>
					<h3 class="mt-4 text-xl font-bold text-slate-900"><?php esc_html_e( 'Custom ERP & Inventory Software', 'blog-pro' ); ?></h3>
					<p class="mt-2 text-sm text-slate-600 leading-relaxed">
						<?php esc_html_e( 'Tailored Point of Sale (POS), warehouse stock tracking, supply chain, and HR/payroll software designed to solve unique operations bottlenecks in Bangladesh.', 'blog-pro' ); ?>
					</p>

					<ul class="mt-5 space-y-2.5 text-sm text-slate-600">
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Multi-branch warehouse & stock transfer', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Real-time sales, profit & loss dashboards', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Thermal barcode printing & POS integration', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Role-based access & audit log security', 'blog-pro' ); ?>
						</li>
					</ul>
				</div>

				<div class="mt-7 pt-4 border-t border-slate-100 flex items-center justify-between">
					<div class="text-xs text-slate-500 font-medium"><?php esc_html_e( 'Starting from', 'blog-pro' ); ?> <span class="text-base font-bold text-indigo-600">৳45,000</span></div>
					<button type="button" onclick="selectServiceForQuote('Custom Business Software / ERP')" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 transition-colors cursor-pointer">
						<?php esc_html_e( 'Get Quote →', 'blog-pro' ); ?>
					</button>
				</div>
			</div>

			<!-- Service 4: AMC Support -->
			<div class="rounded-3xl border border-slate-200 bg-white p-7 hover:border-indigo-300 hover:shadow-md transition-all flex flex-col justify-between">
				<div>
					<div class="flex items-center justify-between">
						<span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
							🛡️ <?php esc_html_e( 'Priority Support', 'blog-pro' ); ?>
						</span>
						<span class="text-3xl">🔧</span>
					</div>
					<h3 class="mt-4 text-xl font-bold text-slate-900"><?php esc_html_e( 'Annual Maintenance Contract (AMC)', 'blog-pro' ); ?></h3>
					<p class="mt-2 text-sm text-slate-600 leading-relaxed">
						<?php esc_html_e( 'Keep your business running without interruptions. Dedicated phone, WhatsApp, AnyDesk remote support, and on-site visits across Dhaka for software & network maintenance.', 'blog-pro' ); ?>
					</p>

					<ul class="mt-5 space-y-2.5 text-sm text-slate-600">
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Immediate AnyDesk / WhatsApp troubleshooting', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'On-site technical support visits in Dhaka', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Scheduled database backup & corruption repair', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Security updates & server health monitoring', 'blog-pro' ); ?>
						</li>
					</ul>
				</div>

				<div class="mt-7 pt-4 border-t border-slate-100 flex items-center justify-between">
					<div class="text-xs text-slate-500 font-medium"><?php esc_html_e( 'Starting from', 'blog-pro' ); ?> <span class="text-base font-bold text-indigo-600">৳15,000/yr</span></div>
					<button type="button" onclick="selectServiceForQuote('Annual Maintenance & Support (AMC)')" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 transition-colors cursor-pointer">
						<?php esc_html_e( 'Get Quote →', 'blog-pro' ); ?>
					</button>
				</div>
			</div>

			<!-- Service 5: BDIX Cloud Hosting -->
			<div class="rounded-3xl border border-slate-200 bg-white p-7 hover:border-indigo-300 hover:shadow-md transition-all flex flex-col justify-between">
				<div>
					<div class="flex items-center justify-between">
						<span class="inline-flex items-center gap-1.5 rounded-full bg-cyan-50 px-3 py-1 text-xs font-semibold text-cyan-700">
							🚀 <?php esc_html_e( 'Ultra Low Latency', 'blog-pro' ); ?>
						</span>
						<span class="text-3xl">☁️</span>
					</div>
					<h3 class="mt-4 text-xl font-bold text-slate-900"><?php esc_html_e( 'BDIX Cloud Hosting & Corporate Email', 'blog-pro' ); ?></h3>
					<p class="mt-2 text-sm text-slate-600 leading-relaxed">
						<?php esc_html_e( 'High-performance cloud servers with direct BDIX connectivity for instant website loading across all Bangladeshi ISPs, paired with spam-free business email.', 'blog-pro' ); ?>
					</p>

					<ul class="mt-5 space-y-2.5 text-sm text-slate-600">
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Direct BDIX connectivity (10-20ms latency)', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Domain registration (.com, .net, .com.bd)', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Google Workspace & cPanel corporate email', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'NVMe SSD storage & free automated SSL', 'blog-pro' ); ?>
						</li>
					</ul>
				</div>

				<div class="mt-7 pt-4 border-t border-slate-100 flex items-center justify-between">
					<div class="text-xs text-slate-500 font-medium"><?php esc_html_e( 'Starting from', 'blog-pro' ); ?> <span class="text-base font-bold text-indigo-600">৳4,500/yr</span></div>
					<button type="button" onclick="selectServiceForQuote('BDIX Cloud Hosting & Corporate Email')" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 transition-colors cursor-pointer">
						<?php esc_html_e( 'Get Quote →', 'blog-pro' ); ?>
					</button>
				</div>
			</div>

			<!-- Service 6: Digital Marketing & Local SEO -->
			<div class="rounded-3xl border border-slate-200 bg-white p-7 hover:border-indigo-300 hover:shadow-md transition-all flex flex-col justify-between">
				<div>
					<div class="flex items-center justify-between">
						<span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">
							📈 <?php esc_html_e( 'Sales Driven', 'blog-pro' ); ?>
						</span>
						<span class="text-3xl">🎯</span>
					</div>
					<h3 class="mt-4 text-xl font-bold text-slate-900"><?php esc_html_e( 'Digital Marketing & BD Local SEO', 'blog-pro' ); ?></h3>
					<p class="mt-2 text-sm text-slate-600 leading-relaxed">
						<?php esc_html_e( 'Targeted Facebook & Instagram ad campaigns that generate real inquiries in Bangladesh, coupled with Google Maps and local SEO to dominate your niche.', 'blog-pro' ); ?>
					</p>

					<ul class="mt-5 space-y-2.5 text-sm text-slate-600">
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Meta (FB/Insta) lead generation ads in BD', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Google Maps & Business profile optimization', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'High-converting sales copy in Bengali & English', 'blog-pro' ); ?>
						</li>
						<li class="flex items-center gap-2">
							<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Weekly ROI analytics & performance reports', 'blog-pro' ); ?>
						</li>
					</ul>
				</div>

				<div class="mt-7 pt-4 border-t border-slate-100 flex items-center justify-between">
					<div class="text-xs text-slate-500 font-medium"><?php esc_html_e( 'Starting from', 'blog-pro' ); ?> <span class="text-base font-bold text-indigo-600">৳18,000/mo</span></div>
					<button type="button" onclick="selectServiceForQuote('Digital Marketing & Local SEO')" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 transition-colors cursor-pointer">
						<?php esc_html_e( 'Get Quote →', 'blog-pro' ); ?>
					</button>
				</div>
			</div>

		</div>
	</section>

	<!-- Bangladesh Service Packages (BDT ৳) -->
	<section class="bg-slate-50/70 py-16 sm:py-20 border-y border-slate-200">
		<div class="mx-auto max-w-7xl px-4 sm:px-6">
			<div class="text-center max-w-2xl mx-auto">
				<p class="text-xs font-bold uppercase tracking-wider text-indigo-600"><?php esc_html_e( 'Clear & Transparent Pricing', 'blog-pro' ); ?></p>
				<h2 class="mt-2 text-3xl sm:text-4xl font-black tracking-tight text-slate-900">
					<?php esc_html_e( 'Estimated Project Packages in BDT (৳)', 'blog-pro' ); ?>
				</h2>
				<p class="mt-3 text-slate-600 text-sm sm:text-base">
					<?php esc_html_e( 'No hidden surprises. All packages include official invoice, VAT compliance documentation, and dedicated warranty support.', 'blog-pro' ); ?>
				</p>
			</div>

			<div class="mt-12 grid md:grid-cols-3 gap-8 items-stretch">

				<!-- Tier 1: Starter -->
				<div class="rounded-3xl border border-slate-200 bg-white p-7 shadow-xs flex flex-col justify-between">
					<div>
						<div class="text-sm font-bold uppercase tracking-wider text-slate-600"><?php esc_html_e( 'Starter / SME', 'blog-pro' ); ?></div>
						<div class="mt-4 flex items-baseline gap-1">
							<span class="text-4xl font-black text-slate-900">৳15,000</span>
							<span class="text-xs text-slate-500"><?php esc_html_e( '/ one-time', 'blog-pro' ); ?></span>
						</div>
						<p class="mt-2 text-sm text-slate-500"><?php esc_html_e( 'Ideal for startups, trade shops, and professional service portfolios.', 'blog-pro' ); ?></p>

						<ul class="mt-6 space-y-3 text-sm text-slate-700">
							<li class="flex items-center gap-2.5">
								<span class="text-indigo-600 font-bold">✓</span> <?php esc_html_e( 'Up to 5 Pages Responsive Website / Basic Tally Setup', 'blog-pro' ); ?>
							</li>
							<li class="flex items-center gap-2.5">
								<span class="text-indigo-600 font-bold">✓</span> <?php esc_html_e( 'Mobile-first design + Fast BDIX hosting setup', 'blog-pro' ); ?>
							</li>
							<li class="flex items-center gap-2.5">
								<span class="text-indigo-600 font-bold">✓</span> <?php esc_html_e( 'Contact & Quote inquiry form with WhatsApp button', 'blog-pro' ); ?>
							</li>
							<li class="flex items-center gap-2.5">
								<span class="text-indigo-600 font-bold">✓</span> <?php esc_html_e( '1 Month Free Bug Fixes & Technical Support', 'blog-pro' ); ?>
							</li>
						</ul>
					</div>

					<button type="button" onclick="selectPackageForQuote('Starter SME (৳15,000)')" class="mt-8 w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm font-bold text-slate-800 hover:bg-slate-50 transition-colors cursor-pointer">
						<?php esc_html_e( 'Select Starter Plan', 'blog-pro' ); ?>
					</button>
				</div>

				<!-- Tier 2: Popular Business -->
				<div class="rounded-3xl border-2 border-indigo-600 bg-white p-7 shadow-xl relative flex flex-col justify-between">
					<div class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-indigo-600 text-white text-xs font-bold px-4 py-1 rounded-full uppercase tracking-wider shadow-xs">
						<?php esc_html_e( 'Most Popular for BD Businesses', 'blog-pro' ); ?>
					</div>

					<div>
						<div class="text-sm font-bold uppercase tracking-wider text-indigo-600"><?php esc_html_e( 'Business / Growth', 'blog-pro' ); ?></div>
						<div class="mt-4 flex items-baseline gap-1">
							<span class="text-4xl font-black text-slate-900">৳38,000</span>
							<span class="text-xs text-slate-500"><?php esc_html_e( 'average', 'blog-pro' ); ?></span>
						</div>
						<p class="mt-2 text-sm text-slate-500"><?php esc_html_e( 'Best for established businesses, retail shops, and e-commerce companies.', 'blog-pro' ); ?></p>

						<ul class="mt-6 space-y-3 text-sm text-slate-700">
							<li class="flex items-center gap-2.5">
								<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Complete E-Commerce / Full Tally Prime Customization', 'blog-pro' ); ?>
							</li>
							<li class="flex items-center gap-2.5">
								<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'bKash, Nagad, Rocket & Card Payment Gateways', 'blog-pro' ); ?>
							</li>
							<li class="flex items-center gap-2.5">
								<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Steadfast / Pathao Courier API Auto-dispatch', 'blog-pro' ); ?>
							</li>
							<li class="flex items-center gap-2.5">
								<span class="text-emerald-600 font-bold">✓</span> <?php esc_html_e( 'Staff training session + 3 Months Priority Support', 'blog-pro' ); ?>
							</li>
						</ul>
					</div>

					<button type="button" onclick="selectPackageForQuote('Business Growth (৳38,000)')" class="mt-8 w-full rounded-2xl bg-indigo-600 px-4 py-3 text-sm font-bold text-white hover:bg-indigo-700 shadow-md transition-all cursor-pointer">
						<?php esc_html_e( 'Choose Business Plan →', 'blog-pro' ); ?>
					</button>
				</div>

				<!-- Tier 3: Enterprise -->
				<div class="rounded-3xl border border-slate-200 bg-white p-7 shadow-xs flex flex-col justify-between">
					<div>
						<div class="text-sm font-bold uppercase tracking-wider text-slate-600"><?php esc_html_e( 'Enterprise / Corporate', 'blog-pro' ); ?></div>
						<div class="mt-4 flex items-baseline gap-1">
							<span class="text-4xl font-black text-slate-900">Custom</span>
							<span class="text-xs text-slate-500"><?php esc_html_e( 'based on scope', 'blog-pro' ); ?></span>
						</div>
						<p class="mt-2 text-sm text-slate-500"><?php esc_html_e( 'Multi-branch operations, factory ERP, customized integrations & SLA.', 'blog-pro' ); ?></p>

						<ul class="mt-6 space-y-3 text-sm text-slate-700">
							<li class="flex items-center gap-2.5">
								<span class="text-indigo-600 font-bold">✓</span> <?php esc_html_e( 'Multi-location real-time data sync & cloud access', 'blog-pro' ); ?>
							</li>
							<li class="flex items-center gap-2.5">
								<span class="text-indigo-600 font-bold">✓</span> <?php esc_html_e( 'Custom ERP modules: Factory, HR, Warehouse, Supply', 'blog-pro' ); ?>
							</li>
							<li class="flex items-center gap-2.5">
								<span class="text-indigo-600 font-bold">✓</span> <?php esc_html_e( 'Dedicated account manager & emergency on-site visit', 'blog-pro' ); ?>
							</li>
							<li class="flex items-center gap-2.5">
								<span class="text-indigo-600 font-bold">✓</span> <?php esc_html_e( '24/7 SLA Guarantee with continuous backups', 'blog-pro' ); ?>
							</li>
						</ul>
					</div>

					<button type="button" onclick="selectPackageForQuote('Enterprise Custom')" class="mt-8 w-full rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm font-bold text-slate-800 hover:bg-slate-50 transition-colors cursor-pointer">
						<?php esc_html_e( 'Talk to Solutions Architect', 'blog-pro' ); ?>
					</button>
				</div>

			</div>
		</div>
	</section>

	<!-- Why Choose Us (BD Business Focus) -->
	<section class="mx-auto max-w-7xl px-4 py-16 sm:py-20">
		<div class="grid lg:grid-cols-12 gap-10 items-center">
			<div class="lg:col-span-5">
				<p class="text-xs font-bold uppercase tracking-wider text-indigo-600"><?php esc_html_e( 'Why Properway Solution', 'blog-pro' ); ?></p>
				<h2 class="mt-2 text-3xl font-black tracking-tight text-slate-900">
					<?php esc_html_e( 'Why Bangladeshi Companies Rely on Our Team', 'blog-pro' ); ?>
				</h2>
				<p class="mt-4 text-slate-600 leading-relaxed text-sm sm:text-base">
					<?php esc_html_e( 'We understand the practical day-to-day realities of doing business in Bangladesh—from NBR VAT rules and local payment gateways to on-site support needs in Dhaka and nationwide.', 'blog-pro' ); ?>
				</p>

				<div class="mt-8 space-y-5">
					<div class="flex gap-4">
						<div class="h-10 w-10 shrink-0 rounded-xl bg-indigo-600 text-white grid place-items-center font-bold text-sm">
							1
						</div>
						<div>
							<h3 class="font-bold text-slate-900"><?php esc_html_e( '100% Genuine Software & NBR Compliance', 'blog-pro' ); ?></h3>
							<p class="text-xs sm:text-sm text-slate-600 mt-0.5"><?php esc_html_e( 'Official license certificates, proper tax invoice, and VAT challan provided for full auditing peace of mind.', 'blog-pro' ); ?></p>
						</div>
					</div>

					<div class="flex gap-4">
						<div class="h-10 w-10 shrink-0 rounded-xl bg-indigo-600 text-white grid place-items-center font-bold text-sm">
							2
						</div>
						<div>
							<h3 class="font-bold text-slate-900"><?php esc_html_e( 'Native Payment & Courier Integrations', 'blog-pro' ); ?></h3>
							<p class="text-xs sm:text-sm text-slate-600 mt-0.5"><?php esc_html_e( 'Seamless bKash merchant API, Nagad, SSLCommerz, and Steadfast parcel booking directly from your admin panel.', 'blog-pro' ); ?></p>
						</div>
					</div>

					<div class="flex gap-4">
						<div class="h-10 w-10 shrink-0 rounded-xl bg-indigo-600 text-white grid place-items-center font-bold text-sm">
							3
						</div>
						<div>
							<h3 class="font-bold text-slate-900"><?php esc_html_e( 'Direct WhatsApp & AnyDesk Remote Support', 'blog-pro' ); ?></h3>
							<p class="text-xs sm:text-sm text-slate-600 mt-0.5"><?php esc_html_e( 'No waiting in endless ticket queues. Get direct access to senior technicians over WhatsApp and phone.', 'blog-pro' ); ?></p>
						</div>
					</div>
				</div>
			</div>

			<div class="lg:col-span-7">
				<div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
					<h3 class="text-lg font-bold text-slate-900 mb-4"><?php esc_html_e( 'Payment Methods Accepted in Bangladesh', 'blog-pro' ); ?></h3>
					<div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
						<div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center gap-2.5">
							<span class="text-xl">💳</span>
							<div class="text-xs font-bold text-slate-800"><?php esc_html_e( 'Bank Transfer (BEFTN / NPSB)', 'blog-pro' ); ?></div>
						</div>
						<div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center gap-2.5">
							<span class="text-xl">📱</span>
							<div class="text-xs font-bold text-slate-800"><?php esc_html_e( 'bKash Merchant', 'blog-pro' ); ?></div>
						</div>
						<div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center gap-2.5">
							<span class="text-xl">⚡</span>
							<div class="text-xs font-bold text-slate-800"><?php esc_html_e( 'Nagad & Rocket', 'blog-pro' ); ?></div>
						</div>
						<div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center gap-2.5">
							<span class="text-xl">🌐</span>
							<div class="text-xs font-bold text-slate-800"><?php esc_html_e( 'SSLCommerz Gateway', 'blog-pro' ); ?></div>
						</div>
						<div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center gap-2.5">
							<span class="text-xl">🏢</span>
							<div class="text-xs font-bold text-slate-800"><?php esc_html_e( 'Corporate Account Cheque', 'blog-pro' ); ?></div>
						</div>
						<div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex items-center gap-2.5">
							<span class="text-xl">📄</span>
							<div class="text-xs font-bold text-slate-800"><?php esc_html_e( 'VAT Invoice / Mushak 6.3', 'blog-pro' ); ?></div>
						</div>
					</div>

					<div class="mt-8 p-5 rounded-2xl bg-indigo-50 border border-indigo-100 flex flex-col sm:flex-row items-center justify-between gap-4">
						<div>
							<div class="font-bold text-indigo-950 text-sm"><?php esc_html_e( 'Need a customized proposal for your management or board?', 'blog-pro' ); ?></div>
							<div class="text-xs text-indigo-800 mt-0.5"><?php esc_html_e( 'We prepare official PDF quotations with breakdown and technical scope.', 'blog-pro' ); ?></div>
						</div>
						<a href="#quote-form" class="shrink-0 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-indigo-700 transition-colors">
							<?php esc_html_e( 'Get Official PDF Quote', 'blog-pro' ); ?>
						</a>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- Testimonials from BD Business Leaders -->
	<section class="bg-slate-50/60 py-16 sm:py-20 border-t border-slate-200">
		<div class="mx-auto max-w-7xl px-4 sm:px-6">
			<div class="text-center max-w-xl mx-auto">
				<p class="text-xs font-bold uppercase tracking-wider text-indigo-600"><?php esc_html_e( 'Client Success', 'blog-pro' ); ?></p>
				<h2 class="mt-2 text-2xl sm:text-3xl font-black tracking-tight text-slate-900">
					<?php esc_html_e( 'Trusted by Businesses Across Bangladesh', 'blog-pro' ); ?>
				</h2>
			</div>

			<div class="mt-10 grid md:grid-cols-3 gap-6">
				<div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
					<div class="flex items-center gap-3">
						<div class="h-10 w-10 rounded-xl bg-indigo-100 text-indigo-700 grid place-items-center font-bold">
							R
						</div>
						<div>
							<div class="font-bold text-slate-900 text-sm">Rafiqul Islam</div>
							<div class="text-xs text-slate-500">Managing Director, Trading Enterprise (Motijheel)</div>
						</div>
					</div>
					<p class="mt-4 text-xs sm:text-sm text-slate-700 leading-relaxed">
						“Properway Solution implemented our Tally Prime multi-user setup and trained our accounts department. Data migration from our older system was 100% accurate without any downtime.”
					</p>
					<div class="mt-4 text-amber-500 text-sm">★★★★★</div>
				</div>

				<div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
					<div class="flex items-center gap-3">
						<div class="h-10 w-10 rounded-xl bg-emerald-100 text-emerald-700 grid place-items-center font-bold">
							F
						</div>
						<div>
							<div class="font-bold text-slate-900 text-sm">Farhana Yasmin</div>
							<div class="text-xs text-slate-500">Founder, E-Commerce Brand (Dhaka)</div>
						</div>
					</div>
					<p class="mt-4 text-xs sm:text-sm text-slate-700 leading-relaxed">
						“The custom WooCommerce store they built loads in under 1 second on BDIX. Their bKash merchant integration and automatic courier parcel dispatch saved us hours of daily manual work.”
					</p>
					<div class="mt-4 text-amber-500 text-sm">★★★★★</div>
				</div>

				<div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs">
					<div class="flex items-center gap-3">
						<div class="h-10 w-10 rounded-xl bg-purple-100 text-purple-700 grid place-items-center font-bold">
							K
						</div>
						<div>
							<div class="font-bold text-slate-900 text-sm">Kamrul Hasan</div>
							<div class="text-xs text-slate-500">Head of Operations, Manufacturing (Gazipur)</div>
						</div>
					</div>
					<p class="mt-4 text-xs sm:text-sm text-slate-700 leading-relaxed">
						“Their AMC support is responsive and dependable. Whenever our team faces any billing or software glitch, their engineer solves it via AnyDesk within minutes.”
					</p>
					<div class="mt-4 text-amber-500 text-sm">★★★★★</div>
				</div>
			</div>
		</div>
	</section>

	<!-- Dedicated Detailed Quotation Request Form (Stores in CPT blogpro_contact) -->
	<section id="quote-form" class="mx-auto max-w-7xl px-4 py-16 sm:py-24">
		<div class="rounded-3xl border border-slate-200 bg-white shadow-xl overflow-hidden">
			<div class="grid lg:grid-cols-12 items-stretch">

				<!-- Left Info Column -->
				<div class="lg:col-span-5 bg-linear-to-br from-indigo-900 via-indigo-800 to-purple-900 text-white p-8 sm:p-12 flex flex-col justify-between">
					<div>
						<div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-indigo-200">
							<?php esc_html_e( 'Official Quotation', 'blog-pro' ); ?>
						</div>
						<h2 class="mt-4 text-2xl sm:text-3xl font-black text-white leading-tight">
							<?php esc_html_e( 'Request a Detailed Proposal & Cost Estimate', 'blog-pro' ); ?>
						</h2>
						<p class="mt-3 text-indigo-100 text-sm leading-relaxed">
							<?php esc_html_e( 'Fill out your requirements below. Your inquiry is recorded directly into our customer system and our team will get in touch with an official proposal.', 'blog-pro' ); ?>
						</p>

						<div class="mt-8 space-y-4">
							<div class="flex items-center gap-3 text-sm">
								<span class="text-xl">📍</span>
								<span>Dhaka, Bangladesh (Support Nationwide)</span>
							</div>
							<div class="flex items-center gap-3 text-sm">
								<span class="text-xl">⏰</span>
								<span>Sat – Thu: 9:00 AM – 8:00 PM BST</span>
							</div>
							<div class="flex items-center gap-3 text-sm">
								<span class="text-xl">💬</span>
								<span>WhatsApp / Phone: +880 1700-000000</span>
							</div>
							<div class="flex items-center gap-3 text-sm">
								<span class="text-xl">✉️</span>
								<span>hello@properwaysolution.com</span>
							</div>
						</div>
					</div>

					<div class="mt-10 pt-6 border-t border-white/10">
						<a href="https://wa.me/8801700000000?text=Hi%20Properway%20Solution,%20I%20would%20like%20to%20request%20a%20quotation." target="_blank" rel="noopener noreferrer" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-600 shadow-md transition-colors">
							<span>💬</span> <?php esc_html_e( 'Instant Discussion on WhatsApp', 'blog-pro' ); ?>
						</a>
					</div>
				</div>

				<!-- Right Form Column -->
				<div class="lg:col-span-7 p-8 sm:p-12">
					<h3 class="text-2xl font-bold text-slate-900 mb-2"><?php esc_html_e( 'Tell Us About Your Project', 'blog-pro' ); ?></h3>
					<p class="text-sm text-slate-500 mb-6"><?php esc_html_e( 'Please provide your details so we can tailor the most accurate quotation for you.', 'blog-pro' ); ?></p>

					<form class="space-y-4" method="post" action="">
						<?php wp_nonce_field( 'blogpro_contact', 'blogpro_contact_nonce' ); ?>
						<input type="hidden" name="blogpro_contact_submit" value="1">
						<input type="hidden" name="is_quotation" value="1">

						<p class="hidden" aria-hidden="true">
							<label for="quote_website_url"><?php esc_html_e( 'Leave this empty', 'blog-pro' ); ?></label>
							<input type="text" id="quote_website_url" name="website_url" tabindex="-1" autocomplete="off">
						</p>

						<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
							<div>
								<label for="quote_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
									<?php esc_html_e( 'Your Name *', 'blog-pro' ); ?>
								</label>
								<input type="text" id="quote_name" name="contact_name" required class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all placeholder:text-slate-400" placeholder="e.g. Shakib Al Hasan">
							</div>
							<div>
								<label for="quote_company" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
									<?php esc_html_e( 'Company / Business Name', 'blog-pro' ); ?>
								</label>
								<input type="text" id="quote_company" name="company" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all placeholder:text-slate-400" placeholder="e.g. PWS Trading Dhaka">
							</div>
						</div>

						<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
							<div>
								<label for="quote_phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
									<?php esc_html_e( 'Mobile / WhatsApp (BD) *', 'blog-pro' ); ?>
								</label>
								<input type="tel" id="quote_phone" name="contact_phone" required class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all placeholder:text-slate-400" placeholder="01XXXXXXXXX">
							</div>
							<div>
								<label for="quote_email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
									<?php esc_html_e( 'Email Address *', 'blog-pro' ); ?>
								</label>
								<input type="email" id="quote_email" name="contact_email" required class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all placeholder:text-slate-400" placeholder="shakib@company.com">
							</div>
						</div>

						<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
							<div>
								<label for="quote_service" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
									<?php esc_html_e( 'Primary Service Needed *', 'blog-pro' ); ?>
								</label>
								<select id="quote_service" name="service" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all bg-white text-slate-800">
									<option value="Tally Prime Licensing & Setup"><?php esc_html_e( 'Tally Prime Licensing, VAT & Training', 'blog-pro' ); ?></option>
									<option value="Custom Web Development"><?php esc_html_e( 'Custom Web & E-Commerce Development', 'blog-pro' ); ?></option>
									<option value="Custom Business Software / ERP"><?php esc_html_e( 'Custom ERP / Inventory / POS Software', 'blog-pro' ); ?></option>
									<option value="Annual Maintenance & Support (AMC)"><?php esc_html_e( 'Annual Maintenance & Support Contract (AMC)', 'blog-pro' ); ?></option>
									<option value="BDIX Cloud Hosting & Corporate Email"><?php esc_html_e( 'BDIX Cloud Hosting & Corporate Email', 'blog-pro' ); ?></option>
									<option value="Digital Marketing & Local SEO"><?php esc_html_e( 'Digital Marketing & Google Ranking', 'blog-pro' ); ?></option>
									<option value="Other Consultation"><?php esc_html_e( 'Other Technical Consultation', 'blog-pro' ); ?></option>
								</select>
							</div>
							<div>
								<label for="quote_budget" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
									<?php esc_html_e( 'Estimated Budget (BDT ৳)', 'blog-pro' ); ?>
								</label>
								<select id="quote_budget" name="budget" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all bg-white text-slate-800">
									<option value="Under ৳25,000"><?php esc_html_e( 'Under ৳25,000 (Starter / Basic)', 'blog-pro' ); ?></option>
									<option value="৳25,000 - ৳50,000"><?php esc_html_e( '৳25,000 - ৳50,000 (Standard Growth)', 'blog-pro' ); ?></option>
									<option value="৳50,000 - ৳1,00,000"><?php esc_html_e( '৳50,000 - ৳1,00,000 (Professional / Custom)', 'blog-pro' ); ?></option>
									<option value="৳1,00,000 - ৳2,50,000"><?php esc_html_e( '৳1,00,000 - ৳2,50,000 (Comprehensive ERP)', 'blog-pro' ); ?></option>
									<option value="Above ৳2,50,000 (Enterprise)"><?php esc_html_e( 'Above ৳2,50,000 (Corporate Enterprise)', 'blog-pro' ); ?></option>
									<option value="Not Decided / Need Discussion"><?php esc_html_e( 'Not Decided / Need Discussion', 'blog-pro' ); ?></option>
								</select>
							</div>
						</div>

						<div>
							<label for="quote_message" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
								<?php esc_html_e( 'Project Requirements & Notes *', 'blog-pro' ); ?>
							</label>
							<textarea id="quote_message" name="contact_message" rows="4" required class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all placeholder:text-slate-400" placeholder="Please describe your current setup, expected features, number of users, or any specific problem you want solved..."></textarea>
						</div>

						<div class="pt-2">
							<button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-8 py-4 text-base font-bold text-white shadow-md hover:bg-indigo-700 hover:shadow-lg active:scale-98 transition-all duration-200 cursor-pointer">
								<span>📋</span> <?php esc_html_e( 'Send Quotation Request Now', 'blog-pro' ); ?>
							</button>
						</div>

						<p class="text-xs text-slate-500 mt-2">
							<?php esc_html_e( 'By clicking submit, your request is safely transmitted to our team in Dhaka. You will receive an email confirmation and our representative will reach out via phone/WhatsApp.', 'blog-pro' ); ?>
						</p>
					</form>
				</div>
			</div>
		</div>
	</section>

</div>

<script>
// Smooth scroll and auto-select service in quotation form
function selectServiceForQuote(serviceName) {
	const quoteSection = document.getElementById('quote-form');
	const serviceSelect = document.getElementById('quote_service');
	if (serviceSelect && serviceName) {
		for (let i = 0; i < serviceSelect.options.length; i++) {
			if (serviceSelect.options[i].value.toLowerCase().includes(serviceName.toLowerCase()) || serviceName.toLowerCase().includes(serviceSelect.options[i].value.toLowerCase())) {
				serviceSelect.selectedIndex = i;
				break;
			}
		}
	}
	if (quoteSection) {
		quoteSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
	}
}

// Select package and auto-fill budget/notes
function selectPackageForQuote(packageName) {
	const quoteSection = document.getElementById('quote-form');
	const budgetSelect = document.getElementById('quote_budget');
	const msgArea = document.getElementById('quote_message');
	if (quoteSection) {
		quoteSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
	}
	if (budgetSelect && packageName) {
		if (packageName.includes('15,000')) {
			budgetSelect.value = 'Under ৳25,000';
		} else if (packageName.includes('38,000')) {
			budgetSelect.value = '৳25,000 - ৳50,000';
		} else if (packageName.includes('Enterprise')) {
			budgetSelect.value = 'Above ৳2,50,000 (Enterprise)';
		}
	}
	if (msgArea && (!msgArea.value || msgArea.value.trim() === '')) {
		msgArea.value = 'Interested in package: ' + packageName + '. Please provide detailed proposal.';
	}
}
</script>

<?php
get_footer();
