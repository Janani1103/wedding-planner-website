<?php
require_once 'config/config.php';
require_once 'config/database.php';

$services_result = null;
try {
    $conn = getDBConnection();
    $services_result = @$conn->query("SELECT * FROM services ORDER BY name");
    $conn->close();
} catch (Exception $e) {
    $services_result = null;
}

$success = isset($_GET['success']) ? $_GET['success'] : '';
$errors = [];
$contact_success = false;

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($name)) $errors[] = 'Name is required.';
    if (empty($email)) $errors[] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';
    if (empty($message)) $errors[] = 'Message is required.';

    if (empty($errors)) {
        try {
            $conn = getDBConnection();
            $stmt = $conn->prepare("INSERT INTO contact_inquiries (name, email, message) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $email, $message);
            if ($stmt->execute()) $contact_success = true;
            $stmt->close();
            $conn->close();
        } catch (Exception $e) { /* Table may not exist yet */ }
    }
}

$page_title = 'Your Dream Wedding, Perfectly Planned';
require_once 'includes/header.php';
?>

<div id="home"></div>
<section class="hero">
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <h1 class="hero-heading">Your Dream Wedding, Perfectly Planned</h1>
        <p class="hero-subheading">From the venue to the last dance, we make it magical.</p>
        <div class="hero-buttons">
            <a href="client/register.php" class="btn btn-hero-client">Client Login / Register</a>
            <a href="admin/login.php" class="btn btn-hero-admin">Admin Login</a>
        </div>
    </div>
</section>

<section id="about" class="scroll-animate">
    <h2 class="section-title">About Us</h2>
    <div class="about-content">
        <div class="about-text animate-from-left">
            <p>We are a premium wedding planning service dedicated to making your special day absolutely perfect. With years of experience and a passion for creating beautiful celebrations, we handle every detail so you can focus on what matters most—enjoying your wedding.</p>
            <p>Our team brings expertise in venue selection, decoration, catering, photography, and entertainment. We work closely with you to understand your vision and bring it to life with elegance and care.</p>
        </div>
        <div class="about-image animate-from-right">
            <img src="assets/images/OIP.jpeg" alt="Wedding Planning Team" onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22600%22 height=%22300%22 viewBox=%220 0 600 300%22%3E%3Crect fill=%22%231e3a5f%22 width=%22600%22 height=%22300%22/%3E%3Ctext x=%22300%22 y=%22160%22 font-family=%22Times New Roman, serif%22 font-size=%2224%22 fill=%22%23fff%22 text-anchor=%22middle%22%3EWedding Planning Team%3C/text%3E%3Ctext x=%22300%22 y=%22190%22 font-family=%22sans-serif%22 font-size=%2214%22 fill=%22%2393c5fd%22 text-anchor=%22middle%22%3EYour trusted partners%3C/text%3E%3C/svg%3E';">
        </div>
    </div>
</section>

<section id="services" class="scroll-animate">
    <h2 class="section-title">Our Services</h2>
    <div class="services-grid">
        <?php 
        $service_labels = ['Venue'=>'Venue Planning', 'Decoration'=>'Decoration & Theme', 'Catering'=>'Catering & Menu', 'Photography'=>'Photography & Videography', 'Entertainment'=>'Entertainment & Music'];
        $service_icons = ['Venue'=>'🏛️', 'Decoration'=>'🌸', 'Catering'=>'🍽️', 'Photography'=>'📷', 'Entertainment'=>'🎵'];
        if ($services_result && is_object($services_result) && $services_result->num_rows > 0):
            $idx = 0;
            while ($service = $services_result->fetch_assoc()): 
                $label = $service_labels[$service['name']] ?? $service['name'];
                $icon = $service_icons[$service['name']] ?? '💒';
        ?>
        <div class="service-card animate-stagger" style="animation-delay: <?php echo $idx * 0.1; ?>s">
            <div class="service-icon"><?php echo $icon; ?></div>
            <h3><?php echo htmlspecialchars($label); ?></h3>
            <p><?php echo htmlspecialchars($service['description']); ?></p>
            <p><strong>LKR <?php echo number_format($service['price']); ?></strong></p>
        </div>
        <?php $idx++; endwhile;
        else:
            $default_services = [
                ['name'=>'Venue Planning', 'description'=>'Beautiful venue selection and booking', 'price'=>150000, 'icon'=>'🏛️'],
                ['name'=>'Decoration & Theme', 'description'=>'Elegant floral and décor arrangements', 'price'=>75000, 'icon'=>'🌸'],
                ['name'=>'Catering & Menu', 'description'=>'Delicious menu for your special day', 'price'=>120000, 'icon'=>'🍽️'],
                ['name'=>'Photography & Videography', 'description'=>'Professional wedding photography', 'price'=>85000, 'icon'=>'📷'],
                ['name'=>'Entertainment & Music', 'description'=>'Music and entertainment', 'price'=>50000, 'icon'=>'🎵']
            ];
            foreach ($default_services as $i => $s):
        ?>
        <div class="service-card animate-stagger" style="animation-delay: <?php echo $i * 0.1; ?>s">
            <div class="service-icon"><?php echo $s['icon']; ?></div>
            <h3><?php echo $s['name']; ?></h3>
            <p><?php echo $s['description']; ?></p>
            <p><strong>LKR <?php echo number_format($s['price']); ?></strong></p>
        </div>
        <?php endforeach; endif; ?>
    </div>
</section>

<section id="testimonials" class="testimonials-section scroll-animate">
    <h2 class="section-title">What Our Couples Say</h2>
    <div class="testimonials-carousel">
        <div class="testimonials-track">
            <div class="testimonial-slide">
                <blockquote>"Wedona made our day absolutely perfect. Every detail was taken care of with such care and elegance."</blockquote>
                <cite>— Sarah & James</cite>
            </div>
            <div class="testimonial-slide">
                <blockquote>"From venue to the last dance, they truly made it magical. Highly recommend!"</blockquote>
                <cite>— Priya & David</cite>
            </div>
            <div class="testimonial-slide">
                <blockquote>"Professional, creative, and so easy to work with. Our dream wedding came true."</blockquote>
                <cite>— Emma & Michael</cite>
            </div>
        </div>
        <button type="button" class="carousel-prev" aria-label="Previous">‹</button>
        <button type="button" class="carousel-next" aria-label="Next">›</button>
    </div>
</section>

<section id="contact" class="scroll-animate">
    <h2 class="section-title">Contact Us</h2>
    <div class="contact-content">
        <div class="contact-info">
            <p><strong>Email:</strong> <a href="mailto:info@wedona.lk">info@wedona.lk</a></p>
            <p><strong>Phone:</strong> <a href="tel:+94112345678">+94 11 234 5678</a></p>
            <p><strong>Address:</strong> 123 Elegant Street, Colombo 07, Sri Lanka</p>
            <div class="social-links">
                <a href="#" aria-label="Facebook">📘</a>
                <a href="#" aria-label="Instagram">📷</a>
            </div>
        </div>
        <div>
            <?php if ($contact_success): ?>
                <div class="success-msg">Thank you! Your message has been sent successfully.</div>
            <?php endif; ?>
            <?php foreach ($errors as $e): ?>
                <div class="error-msg"><?php echo htmlspecialchars($e); ?></div>
            <?php endforeach; ?>
            <form method="POST" action="index.php#contact" id="contact-form">
                <input type="hidden" name="contact_submit" value="1">
                <div class="form-group">
                    <label for="name">Name *</label>
                    <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="message">Message *</label>
                    <textarea id="message" name="message" required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Send Message</button>
            </form>
        </div>
    </div>
</section>

<script src="assets/js/landing.js"></script>
<script>
document.getElementById('contact-form')?.addEventListener('submit', function(e) {
    const name = document.getElementById('name').value.trim();
    const email = document.getElementById('email').value.trim();
    const message = document.getElementById('message').value.trim();
    if (!name || !email || !message) {
        e.preventDefault();
        alert('Please fill in all required fields.');
        return false;
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
