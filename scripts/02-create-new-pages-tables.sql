-- ============================================
-- Educational Materials Table
-- ============================================
CREATE TABLE IF NOT EXISTS educational_materials (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description LONGTEXT NOT NULL,
    content LONGTEXT NOT NULL,
    category VARCHAR(100),
    file_url VARCHAR(255),
    file_type VARCHAR(50),
    file_size INT,
    download_count INT DEFAULT 0,
    thumbnail_url VARCHAR(255),
    author VARCHAR(150),
    publish_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_date DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_published BOOLEAN DEFAULT 0,
    is_featured BOOLEAN DEFAULT 0,
    view_count INT DEFAULT 0,
    created_by INT,
    updated_by INT,
    meta_keywords VARCHAR(255),
    meta_description VARCHAR(255),
    seo_slug VARCHAR(255) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admin_users(id),
    FOREIGN KEY (updated_by) REFERENCES admin_users(id),
    INDEX idx_category (category),
    INDEX idx_published (is_published),
    INDEX idx_featured (is_featured)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Blogs and News Table
-- ============================================
CREATE TABLE IF NOT EXISTS blogs_and_news (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    excerpt VARCHAR(500),
    content LONGTEXT NOT NULL,
    featured_image_url VARCHAR(255),
    category VARCHAR(100),
    author_name VARCHAR(150) NOT NULL,
    author_email VARCHAR(150),
    publish_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_date DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_published BOOLEAN DEFAULT 0,
    is_featured BOOLEAN DEFAULT 0,
    view_count INT DEFAULT 0,
    comment_count INT DEFAULT 0,
    tags VARCHAR(255),
    meta_keywords VARCHAR(255),
    meta_description VARCHAR(255),
    created_by INT,
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admin_users(id),
    FOREIGN KEY (updated_by) REFERENCES admin_users(id),
    INDEX idx_category (category),
    INDEX idx_published (is_published),
    INDEX idx_featured (is_featured),
    INDEX idx_author (author_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Frequently Asked Questions Table
-- ============================================
CREATE TABLE IF NOT EXISTS faqs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    question VARCHAR(500) NOT NULL,
    answer LONGTEXT NOT NULL,
    category VARCHAR(100),
    display_order INT DEFAULT 0,
    is_published BOOLEAN DEFAULT 1,
    view_count INT DEFAULT 0,
    helpful_count INT DEFAULT 0,
    not_helpful_count INT DEFAULT 0,
    created_by INT,
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_date DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admin_users(id),
    FOREIGN KEY (updated_by) REFERENCES admin_users(id),
    INDEX idx_category (category),
    INDEX idx_published (is_published),
    INDEX idx_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Downloads Table
-- ============================================
CREATE TABLE IF NOT EXISTS downloads (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description LONGTEXT,
    file_url VARCHAR(255) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    file_path VARCHAR(255),
    category VARCHAR(100),
    version VARCHAR(50),
    download_count INT DEFAULT 0,
    is_published BOOLEAN DEFAULT 1,
    is_featured BOOLEAN DEFAULT 0,
    display_order INT DEFAULT 0,
    release_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_date DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    thumbnail_url VARCHAR(255),
    requires_login BOOLEAN DEFAULT 0,
    changelog TEXT,
    system_requirements VARCHAR(255),
    created_by INT,
    updated_by INT,
    meta_keywords VARCHAR(255),
    meta_description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admin_users(id),
    FOREIGN KEY (updated_by) REFERENCES admin_users(id),
    INDEX idx_category (category),
    INDEX idx_published (is_published),
    INDEX idx_featured (is_featured),
    INDEX idx_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Footer Links Management Table
-- ============================================
CREATE TABLE IF NOT EXISTS footer_links (
    id INT PRIMARY KEY AUTO_INCREMENT,
    section_name VARCHAR(100) NOT NULL,
    link_title VARCHAR(150) NOT NULL,
    link_url VARCHAR(255) NOT NULL,
    display_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT 1,
    link_type ENUM('internal', 'external', 'page', 'email', 'phone') DEFAULT 'internal',
    icon_class VARCHAR(100),
    target_blank BOOLEAN DEFAULT 0,
    created_by INT,
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_date DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admin_users(id),
    FOREIGN KEY (updated_by) REFERENCES admin_users(id),
    INDEX idx_section (section_name),
    INDEX idx_active (is_active),
    INDEX idx_order (display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Page Statistics Table (tracks all page views)
-- ============================================
CREATE TABLE IF NOT EXISTS page_statistics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    page_type VARCHAR(100) NOT NULL,
    page_id INT NOT NULL,
    user_ip VARCHAR(45),
    user_agent TEXT,
    referrer VARCHAR(500),
    view_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    session_id VARCHAR(255),
    INDEX idx_page_type (page_type),
    INDEX idx_page_id (page_id),
    INDEX idx_timestamp (view_timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Insert Sample Footer Links
-- ============================================
INSERT INTO footer_links (section_name, link_title, link_url, display_order, link_type) VALUES
('Quick Links', 'Home', '/', 1, 'internal'),
('Quick Links', 'About Us', '/about.php', 2, 'internal'),
('Quick Links', 'Services', '/programs.php', 3, 'internal'),
('Quick Links', 'Contact', '/contact.php', 4, 'internal'),
('Resources', 'Educational Materials', '/educational-materials.php', 1, 'internal'),
('Resources', 'Blogs & News', '/blogs-and-news.php', 2, 'internal'),
('Resources', 'FAQs', '/faq.php', 3, 'internal'),
('Resources', 'Downloads', '/download.php', 4, 'internal'),
('Support', 'Volunteer', '/volunteer.php', 1, 'internal'),
('Support', 'Donate', '/donation.php', 2, 'internal'),
('Support', 'Partnerships', '/partnership.php', 3, 'internal'),
('Legal', 'Privacy Policy', '/privacy-policy.php', 1, 'page'),
('Legal', 'Terms of Service', '/terms-of-service.php', 2, 'page'),
('Legal', 'Cookie Policy', '/cookie-policy.php', 3, 'page'),
('Social', 'Facebook', 'https://facebook.com/mugugaimpact', 1, 'external'),
('Social', 'Twitter', 'https://twitter.com/mugugaimpact', 2, 'external'),
('Social', 'LinkedIn', 'https://linkedin.com/company/mugugaimpact', 3, 'external'),
('Contact', 'Email', 'info@mugugaimpact.org', 4, 'email'),
('Contact', 'Phone', '+254700000000', 5, 'phone');
