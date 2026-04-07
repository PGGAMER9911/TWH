<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/data.php';

$data = get_site_data();
$services = $data['services'];
$testimonials = $data['testimonials'];
$formState = process_contact_form();
$errors = $formState['errors'];
$successMessage = $formState['successMessage'];
$formData = $formState['formData'];
$csrfToken = $formState['csrfToken'];
$isAuthenticated = is_user_authenticated();
$contactReturnTarget = resolve_auth_redirect_target('info.php#contact-section', 'info.php#contact-section');
$loginRedirectUrl = 'login.php?redirect=' . rawurlencode($contactReturnTarget);
$registerRedirectUrl = 'register.php?redirect=' . rawurlencode($contactReturnTarget);
$checkAvailabilityUrl = $isAuthenticated ? '#contact-section' : $loginRedirectUrl;

render_page_start('Info | The Wedding House', 'info');
?>
<section class="info-hero relative overflow-hidden py-20 md:py-28">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(83,140,122,0.32),transparent_45%),radial-gradient(circle_at_80%_25%,rgba(216,184,122,0.18),transparent_48%),linear-gradient(180deg,rgba(4,17,16,0.2),rgba(4,15,14,0.68))]"></div>
    <div class="relative mx-auto w-[min(1160px,92vw)] text-center">
        <div class="info-hero-shell mx-auto max-w-5xl rounded-[2rem] p-6 sm:p-8 md:p-10">
            <p class="reveal-item mb-4 text-xs uppercase tracking-[0.3em] text-gold/90" data-anim="fade-up">Bookings</p>
            <h1 class="split-text reveal-item mx-auto max-w-5xl font-display text-5xl leading-[1.04] text-cloud sm:text-6xl md:text-7xl lg:text-[5.1rem]" data-anim="fade-up">Premium wedding films and photos designed to move you every time you rewatch.</h1>
            <p class="reveal-item mx-auto mt-5 max-w-3xl text-mist/82" data-anim="fade-up">Get a story-first coverage plan, clear timeline support, and a cinematic final delivery tailored to your celebration style.</p>
            <div class="reveal-item mt-10 flex flex-wrap justify-center gap-3" data-anim="fade-up">
                <a href="<?php echo htmlspecialchars($checkAvailabilityUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn-lift info-cta-glow inline-flex rounded-full bg-mint px-7 py-3.5 text-sm font-semibold uppercase tracking-[0.12em] text-deep">Check Availability</a>
                <a href="#services" class="info-cta-glow inline-flex rounded-full border border-mint/55 px-7 py-3.5 text-sm font-semibold uppercase tracking-[0.12em] text-cloud transition-all duration-300 hover:bg-mint hover:text-deep">View Services</a>
            </div>
        </div>
    </div>
</section>

<section id="services" class="relative py-16 md:py-20">
    <div class="mx-auto w-[min(1160px,92vw)]">
        <div class="reveal-item mb-10 text-center" data-anim="fade-up">
            <p class="mb-2 text-xs uppercase tracking-[0.28em] text-mint/90">Services</p>
            <h2 class="split-text mx-auto max-w-4xl font-display text-4xl text-cloud md:text-5xl">Coverage options built for emotional, high-end storytelling.</h2>
        </div>

        <div class="info-service-grid grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
            <?php foreach ($services as $service): ?>
                <article class="info-service-card reveal-item rounded-2xl border border-white/12 bg-pine/42 p-7" data-anim="fade-up">
                    <h3 class="font-display text-3xl text-cloud"><?php echo htmlspecialchars($service['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="mt-3 text-sm text-mist/78"><?php echo htmlspecialchars($service['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <ul class="mt-4 grid gap-2 text-sm text-mist/75">
                        <li>- Story-first planning call</li>
                        <li>- Premium cinematic editing</li>
                        <li>- Fast and secure final delivery</li>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="relative py-16 md:py-20">
    <div class="mx-auto w-[min(1160px,92vw)]">
        <div class="reveal-item mb-7 text-center" data-anim="fade-up">
            <p class="mb-2 text-xs uppercase tracking-[0.28em] text-mint/90">Social Proof</p>
            <h2 class="split-text mx-auto max-w-4xl font-display text-4xl text-cloud md:text-5xl">Trusted by couples across destination and city weddings.</h2>
        </div>

        <div class="testimonial-slider reveal-item overflow-hidden rounded-3xl border border-white/12 bg-white/[0.04] p-3" data-anim="fade-up">
            <div class="testimonial-track flex gap-3" id="info-testimonial-track">
                <?php foreach ($testimonials as $testimonial): ?>
                    <article class="testimonial-card min-w-full rounded-2xl border border-white/10 bg-pine/40 p-8 md:p-10">
                        <p class="text-xl leading-relaxed text-cloud/92 md:text-2xl">&ldquo;<?php echo htmlspecialchars($testimonial['quote'], ENT_QUOTES, 'UTF-8'); ?>&rdquo;</p>
                        <p class="mt-6 text-xs uppercase tracking-[0.24em] text-mint/90"><?php echo htmlspecialchars($testimonial['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="mt-1 text-sm text-mist/70"><?php echo htmlspecialchars($testimonial['place'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section class="relative py-10 md:py-14">
    <div class="mx-auto w-[min(1160px,92vw)]">
        <article class="reveal-item rounded-3xl border border-white/12 bg-white/[0.035] p-7 md:p-9" data-anim="fade-up">
            <p class="mb-2 text-xs uppercase tracking-[0.26em] text-mint/90">Why Choose Us</p>
            <h2 class="font-display text-4xl text-cloud md:text-5xl">Built for couples who want meaning, not just coverage.</h2>
            <div class="mt-6 grid gap-4 md:grid-cols-2">
                <article class="info-why-card rounded-2xl border border-white/12 bg-black/20 p-5">
                    <span class="info-why-icon">01</span>
                    <p class="mt-3 text-sm text-mist/80">Calm on-ground direction so you stay present in your day.</p>
                </article>
                <article class="info-why-card rounded-2xl border border-white/12 bg-black/20 p-5">
                    <span class="info-why-icon">02</span>
                    <p class="mt-3 text-sm text-mist/80">Story-driven edits that feel emotional, not repetitive.</p>
                </article>
                <article class="info-why-card rounded-2xl border border-white/12 bg-black/20 p-5">
                    <span class="info-why-icon">03</span>
                    <p class="mt-3 text-sm text-mist/80">Consistent premium color and finish across all deliverables.</p>
                </article>
                <article class="info-why-card rounded-2xl border border-white/12 bg-black/20 p-5">
                    <span class="info-why-icon">04</span>
                    <p class="mt-3 text-sm text-mist/80">Transparent process from booking to final handover.</p>
                </article>
            </div>
        </article>
    </div>
</section>

<section id="contact-section" class="relative pb-24 pt-12 md:pb-28 md:pt-16">
    <div class="info-contact-shell mx-auto rounded-3xl border border-mint/25 bg-gradient-to-br from-pine/35 via-deep/40 to-black/35 p-4 md:p-5">
        <div class="mx-auto grid w-[min(1160px,92vw)] gap-6 lg:grid-cols-[0.78fr_1.22fr]">
            <aside class="info-contact-aside reveal-item rounded-3xl border border-white/12 bg-white/[0.04] p-8" data-anim="fade-up">
                <p class="mb-3 text-xs uppercase tracking-[0.25em] text-mint/90">Contact</p>
                <h2 class="font-display text-4xl text-cloud">Let's plan your wedding coverage.</h2>
                <p class="mt-4 text-mist/78">Share your date, location, and style. We will send availability and a curated package recommendation within 24 hours.</p>
                <ul class="mt-6 grid gap-2 text-sm text-mist/75">
                    <li>- Response in 24 hours</li>
                    <li>- Tailored quote based on your events</li>
                    <li>- Film + photo planning support</li>
                </ul>
            </aside>

            <div class="info-form-panel reveal-item rounded-3xl border border-mint/35 bg-white/[0.08] p-6 backdrop-blur-[8px] md:p-8" data-anim="fade-up">
                <?php if (!$isAuthenticated): ?>
                    <article class="info-auth-lock rounded-2xl border border-gold/35 bg-black/28 p-6 md:p-7">
                        <p class="text-xs uppercase tracking-[0.24em] text-gold/90">Secure Access</p>
                        <h3 class="mt-2 font-display text-4xl text-cloud">Log in first to access the inquiry form.</h3>
                        <p class="mt-4 text-sm leading-relaxed text-mist/78">Your account helps you manage project status, updates, and delivery access from one private dashboard.</p>
                        <div class="mt-7 flex flex-wrap gap-3">
                            <a href="<?php echo htmlspecialchars($loginRedirectUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn-lift info-cta-glow inline-flex rounded-full bg-mint px-6 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-deep">Login</a>
                            <a href="<?php echo htmlspecialchars($registerRedirectUrl, ENT_QUOTES, 'UTF-8'); ?>" class="info-cta-glow inline-flex rounded-full border border-gold/55 px-6 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-cloud transition-all duration-300 hover:bg-gold hover:text-ink">Register</a>
                        </div>
                    </article>
                <?php else: ?>
                    <?php if (isset($errors['csrf'])): ?>
                        <p class="mb-5 rounded-xl border border-rose-300/35 bg-rose-300/12 px-4 py-3 text-sm text-rose-100"><?php echo htmlspecialchars($errors['csrf'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>

                    <?php if ($successMessage !== ''): ?>
                        <p class="mb-5 rounded-xl border border-emerald-300/35 bg-emerald-300/12 px-4 py-3 text-sm text-emerald-100"><?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>

                    <form id="contact-form" method="post" action="info.php#contact-section" novalidate class="grid gap-4">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="grid gap-4 md:grid-cols-2">
                            <label>
                                First Name
                                <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="text" name="first_name" value="<?php echo htmlspecialchars($formData['first_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                <?php if (isset($errors['first_name'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['first_name'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                            </label>
                            <label>
                                Last Name
                                <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="text" name="last_name" value="<?php echo htmlspecialchars($formData['last_name'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                <?php if (isset($errors['last_name'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['last_name'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                            </label>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <label>
                                Email
                                <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="email" name="email" value="<?php echo htmlspecialchars($formData['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
                                <?php if (isset($errors['email'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                            </label>
                            <label>
                                Phone
                                <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="tel" name="phone" value="<?php echo htmlspecialchars($formData['phone'], ENT_QUOTES, 'UTF-8'); ?>">
                            </label>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <label>
                                Event Date
                                <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="date" name="event_date" value="<?php echo htmlspecialchars($formData['event_date'], ENT_QUOTES, 'UTF-8'); ?>">
                            </label>
                            <label>
                                Location
                                <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="text" name="location" value="<?php echo htmlspecialchars($formData['location'], ENT_QUOTES, 'UTF-8'); ?>">
                            </label>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <label>
                                Guest Count
                                <input class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" type="number" min="1" name="guest_count" value="<?php echo htmlspecialchars($formData['guest_count'], ENT_QUOTES, 'UTF-8'); ?>">
                            </label>
                            <label>
                                Service Needed
                                <select class="info-select-field mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" name="services">
                                    <option value="" <?php echo $formData['services'] === '' ? 'selected' : ''; ?>>Choose service</option>
                                    <option value="photography" <?php echo $formData['services'] === 'photography' ? 'selected' : ''; ?>>Photography</option>
                                    <option value="films" <?php echo $formData['services'] === 'films' ? 'selected' : ''; ?>>Films</option>
                                    <option value="both" <?php echo $formData['services'] === 'both' ? 'selected' : ''; ?>>Photography + Films</option>
                                </select>
                            </label>
                        </div>

                        <label>
                            Wedding Details
                            <textarea class="mt-1 w-full rounded-xl border border-white/20 bg-black/30 px-3 py-2.5 text-cloud placeholder:text-cloud/45 focus:border-mint/70 focus:outline-none focus:ring-2 focus:ring-mint/35" name="message" rows="5" placeholder="Share your celebration style, venue, and what matters most." required><?php echo htmlspecialchars($formData['message'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                            <?php if (isset($errors['message'])): ?><small class="mt-1 text-sm text-rose-300"><?php echo htmlspecialchars($errors['message'], ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                        </label>

                        <button class="btn-lift info-cta-glow mt-2 inline-flex w-fit rounded-full bg-mint px-6 py-3 text-sm font-semibold uppercase tracking-[0.12em] text-deep" type="submit">Reserve Your Date</button>
                    </form>
                <?php endif; ?>
        </div>
    </div>
</div>
</section>

<?php render_page_end(); ?>
