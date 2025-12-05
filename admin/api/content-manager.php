<?php
/**
 * Admin Content Manager
 * CRUD operations for all 17 pages and content types
 */

require_once '../../config/database.php';
require_once '../../config/security.php';

class AdminContentManager {
    private $db;
    private $securityHandler;

    public function __construct() {
        $this->db = new Database();
        $this->securityHandler = new SecurityHandler();
    }

    // ==================== PAGES MANAGEMENT ====================

    /**
     * Get all pages
     */
    public function getPages($filters = []) {
        try {
            $pdo = $this->db->getConnection();
            $query = "SELECT id, slug, title, page_name, is_published, created_at, updated_at FROM pages WHERE 1=1";
            $params = [];

            if (isset($filters['published'])) {
                $query .= " AND is_published = :published";
                $params[':published'] = $filters['published'];
            }

            $query .= " ORDER BY created_at DESC";
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);

            return ['success' => true, 'pages' => $stmt->fetchAll(PDO::FETCH_ASSOC)];

        } catch (Exception $e) {
            error_log('Get Pages Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Get single page by ID
     */
    public function getPageById($pageId) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("SELECT * FROM pages WHERE id = :id");
            $stmt->execute([':id' => (int)$pageId]);
            $page = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$page) {
                return ['success' => false, 'error' => 'Page not found'];
            }

            // Get page sections
            $sectStmt = $pdo->prepare("SELECT * FROM page_sections WHERE page_id = :id ORDER BY section_order ASC");
            $sectStmt->execute([':id' => (int)$pageId]);
            $page['sections'] = $sectStmt->fetchAll(PDO::FETCH_ASSOC);

            return ['success' => true, 'page' => $page];

        } catch (Exception $e) {
            error_log('Get Page Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Create or update page
     */
    public function savePage($data, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $pdo->beginTransaction();

            // Validate required fields
            if (empty($data['title']) || empty($data['slug']) || empty($data['page_name'])) {
                return ['success' => false, 'error' => 'Missing required fields'];
            }

            $pageId = $data['id'] ?? null;
            $isPublished = isset($data['is_published']) ? 1 : 0;

            if ($pageId) {
                // Update existing page
                $stmt = $pdo->prepare("
                    UPDATE pages 
                    SET title = :title, content = :content, meta_description = :meta_desc,
                        meta_keywords = :meta_keys, is_published = :published, updated_by = :admin_id,
                        updated_at = NOW()
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':title' => sanitizeInput($data['title']),
                    ':content' => $data['content'],
                    ':meta_desc' => sanitizeInput($data['meta_description'] ?? ''),
                    ':meta_keys' => sanitizeInput($data['meta_keywords'] ?? ''),
                    ':published' => $isPublished,
                    ':admin_id' => $adminId,
                    ':id' => (int)$pageId
                ]);
            } else {
                // Create new page
                $stmt = $pdo->prepare("
                    INSERT INTO pages (slug, title, page_name, content, meta_description, meta_keywords, is_published, created_by, updated_by)
                    VALUES (:slug, :title, :page_name, :content, :meta_desc, :meta_keys, :published, :created_by, :updated_by)
                ");
                $stmt->execute([
                    ':slug' => sanitizeInput($data['slug']),
                    ':title' => sanitizeInput($data['title']),
                    ':page_name' => sanitizeInput($data['page_name']),
                    ':content' => $data['content'],
                    ':meta_desc' => sanitizeInput($data['meta_description'] ?? ''),
                    ':meta_keys' => sanitizeInput($data['meta_keywords'] ?? ''),
                    ':published' => $isPublished,
                    ':created_by' => $adminId,
                    ':updated_by' => $adminId
                ]);
                $pageId = $pdo->lastInsertId();
            }

            // Save page sections if provided
            if (!empty($data['sections'])) {
                // Delete existing sections
                $delStmt = $pdo->prepare("DELETE FROM page_sections WHERE page_id = :id");
                $delStmt->execute([':id' => (int)$pageId]);

                // Insert new sections
                $sectStmt = $pdo->prepare("
                    INSERT INTO page_sections (page_id, section_title, section_content, section_image, section_order, is_active)
                    VALUES (:page_id, :title, :content, :image, :order, :active)
                ");

                foreach ($data['sections'] as $index => $section) {
                    $sectStmt->execute([
                        ':page_id' => (int)$pageId,
                        ':title' => sanitizeInput($section['title'] ?? ''),
                        ':content' => $section['content'] ?? '',
                        ':image' => sanitizeInput($section['image'] ?? ''),
                        ':order' => (int)$index,
                        ':active' => 1
                    ]);
                }
            }

            $this->logAudit($adminId, 'save_page', 'pages', $pageId, null, ['title' => $data['title']]);

            $pdo->commit();

            return ['success' => true, 'message' => 'Page saved successfully', 'page_id' => $pageId];

        } catch (Exception $e) {
            error_log('Save Page Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Delete page
     */
    public function deletePage($pageId, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("DELETE FROM page_sections WHERE page_id = :id");
            $stmt->execute([':id' => (int)$pageId]);

            $stmt = $pdo->prepare("DELETE FROM pages WHERE id = :id");
            $stmt->execute([':id' => (int)$pageId]);

            $this->logAudit($adminId, 'delete_page', 'pages', $pageId, null, null);

            $pdo->commit();

            return ['success' => true, 'message' => 'Page deleted'];

        } catch (Exception $e) {
            error_log('Delete Page Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    // ==================== TESTIMONIALS ====================

    /**
     * Get all testimonials
     */
    public function getTestimonials() {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->query("SELECT * FROM testimonials ORDER BY created_at DESC");
            return ['success' => true, 'testimonials' => $stmt->fetchAll(PDO::FETCH_ASSOC)];

        } catch (Exception $e) {
            error_log('Get Testimonials Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Save testimonial
     */
    public function saveTestimonial($data, $adminId) {
        try {
            $pdo = $this->db->getConnection();

            if (empty($data['author_name']) || empty($data['testimonial_text'])) {
                return ['success' => false, 'error' => 'Required fields missing'];
            }

            $isPublished = isset($data['is_published']) ? 1 : 0;

            if (!empty($data['id'])) {
                $stmt = $pdo->prepare("
                    UPDATE testimonials 
                    SET author_name = :name, author_role = :role, testimonial_text = :text,
                        rating = :rating, is_published = :published
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['author_name']),
                    ':role' => sanitizeInput($data['author_role'] ?? ''),
                    ':text' => sanitizeInput($data['testimonial_text']),
                    ':rating' => (int)($data['rating'] ?? 5),
                    ':published' => $isPublished,
                    ':id' => (int)$data['id']
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO testimonials (author_name, author_role, testimonial_text, rating, is_published)
                    VALUES (:name, :role, :text, :rating, :published)
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['author_name']),
                    ':role' => sanitizeInput($data['author_role'] ?? ''),
                    ':text' => sanitizeInput($data['testimonial_text']),
                    ':rating' => (int)($data['rating'] ?? 5),
                    ':published' => $isPublished
                ]);
            }

            return ['success' => true, 'message' => 'Testimonial saved'];

        } catch (Exception $e) {
            error_log('Save Testimonial Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Delete testimonial
     */
    public function deleteTestimonial($testimonialId, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = :id");
            $stmt->execute([':id' => (int)$testimonialId]);

            $this->logAudit($adminId, 'delete_testimonial', 'testimonials', $testimonialId, null, null);

            return ['success' => true, 'message' => 'Testimonial deleted'];

        } catch (Exception $e) {
            error_log('Delete Testimonial Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    // ==================== GALLERY ====================

    /**
     * Get gallery images
     */
    public function getGallery($category = null) {
        try {
            $pdo = $this->db->getConnection();
            $query = "SELECT * FROM gallery WHERE is_published = 1";
            $params = [];

            if ($category) {
                $query .= " AND category = :category";
                $params[':category'] = $category;
            }

            $query .= " ORDER BY image_order ASC";
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);

            return ['success' => true, 'images' => $stmt->fetchAll(PDO::FETCH_ASSOC)];

        } catch (Exception $e) {
            error_log('Get Gallery Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Add gallery image
     */
    public function addGalleryImage($imageUrl, $title, $description, $category, $adminId) {
        try {
            $pdo = $this->db->getConnection();

            $stmt = $pdo->prepare("
                INSERT INTO gallery (image_url, image_title, description, category, uploaded_by, is_published)
                VALUES (:url, :title, :desc, :category, :admin_id, 1)
            ");

            $stmt->execute([
                ':url' => sanitizeInput($imageUrl),
                ':title' => sanitizeInput($title),
                ':desc' => sanitizeInput($description),
                ':category' => sanitizeInput($category),
                ':admin_id' => $adminId
            ]);

            return ['success' => true, 'message' => 'Image added to gallery'];

        } catch (Exception $e) {
            error_log('Add Gallery Image Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Delete gallery image
     */
    public function deleteGalleryImage($imageId, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("DELETE FROM gallery WHERE id = :id");
            $stmt->execute([':id' => (int)$imageId]);

            return ['success' => true, 'message' => 'Image removed from gallery'];

        } catch (Exception $e) {
            error_log('Delete Gallery Image Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    // ==================== TEAM MEMBERS ====================

    /**
     * Get team members
     */
    public function getTeamMembers() {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->query("SELECT * FROM team_members WHERE is_active = 1 ORDER BY member_name ASC");
            return ['success' => true, 'members' => $stmt->fetchAll(PDO::FETCH_ASSOC)];

        } catch (Exception $e) {
            error_log('Get Team Members Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Save team member
     */
    public function saveTeamMember($data, $adminId) {
        try {
            $pdo = $this->db->getConnection();

            if (empty($data['member_name'])) {
                return ['success' => false, 'error' => 'Member name required'];
            }

            if (!empty($data['id'])) {
                $stmt = $pdo->prepare("
                    UPDATE team_members 
                    SET member_name = :name, position = :position, department = :dept,
                        bio = :bio, email = :email, phone = :phone, is_active = :active
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['member_name']),
                    ':position' => sanitizeInput($data['position'] ?? ''),
                    ':dept' => sanitizeInput($data['department'] ?? ''),
                    ':bio' => sanitizeInput($data['bio'] ?? ''),
                    ':email' => sanitizeEmail($data['email'] ?? ''),
                    ':phone' => sanitizePhoneNumber($data['phone'] ?? ''),
                    ':active' => isset($data['is_active']) ? 1 : 0,
                    ':id' => (int)$data['id']
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO team_members (member_name, position, department, bio, email, phone, is_active)
                    VALUES (:name, :position, :dept, :bio, :email, :phone, :active)
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['member_name']),
                    ':position' => sanitizeInput($data['position'] ?? ''),
                    ':dept' => sanitizeInput($data['department'] ?? ''),
                    ':bio' => sanitizeInput($data['bio'] ?? ''),
                    ':email' => sanitizeEmail($data['email'] ?? ''),
                    ':phone' => sanitizePhoneNumber($data['phone'] ?? ''),
                    ':active' => 1
                ]);
            }

            return ['success' => true, 'message' => 'Team member saved'];

        } catch (Exception $e) {
            error_log('Save Team Member Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Delete team member
     */
    public function deleteTeamMember($memberId, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("UPDATE team_members SET is_active = 0 WHERE id = :id");
            $stmt->execute([':id' => (int)$memberId]);

            return ['success' => true, 'message' => 'Team member removed'];

        } catch (Exception $e) {
            error_log('Delete Team Member Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    // ==================== BLOG POSTS / SUCCESS STORIES ====================

    /**
     * Get blog posts
     */
    public function getBlogPosts($filters = []) {
        try {
            $pdo = $this->db->getConnection();
            $query = "SELECT * FROM blog_posts WHERE is_published = 1";
            $params = [];

            if (!empty($filters['category'])) {
                $query .= " AND category = :category";
                $params[':category'] = $filters['category'];
            }

            $query .= " ORDER BY published_at DESC";
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);

            return ['success' => true, 'posts' => $stmt->fetchAll(PDO::FETCH_ASSOC)];

        } catch (Exception $e) {
            error_log('Get Blog Posts Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Save blog post
     */
    public function saveBlogPost($data, $adminId) {
        try {
            $pdo = $this->db->getConnection();

            if (empty($data['title']) || empty($data['content'])) {
                return ['success' => false, 'error' => 'Title and content required'];
            }

            $isPublished = isset($data['is_published']) ? 1 : 0;

            if (!empty($data['id'])) {
                $stmt = $pdo->prepare("
                    UPDATE blog_posts 
                    SET title = :title, content = :content, excerpt = :excerpt,
                        category = :category, is_published = :published, published_at = NOW()
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':title' => sanitizeInput($data['title']),
                    ':content' => $data['content'],
                    ':excerpt' => sanitizeInput($data['excerpt'] ?? ''),
                    ':category' => sanitizeInput($data['category'] ?? ''),
                    ':published' => $isPublished,
                    ':id' => (int)$data['id']
                ]);
            } else {
                $slug = strtolower(str_replace([' ', '/'], ['-', '-'], $data['title']));

                $stmt = $pdo->prepare("
                    INSERT INTO blog_posts (title, slug, content, excerpt, category, author_id, is_published, published_at)
                    VALUES (:title, :slug, :content, :excerpt, :category, :author_id, :published, NOW())
                ");
                $stmt->execute([
                    ':title' => sanitizeInput($data['title']),
                    ':slug' => sanitizeInput($slug),
                    ':content' => $data['content'],
                    ':excerpt' => sanitizeInput($data['excerpt'] ?? ''),
                    ':category' => sanitizeInput($data['category'] ?? ''),
                    ':author_id' => $adminId,
                    ':published' => $isPublished
                ]);
            }

            return ['success' => true, 'message' => 'Blog post saved'];

        } catch (Exception $e) {
            error_log('Save Blog Post Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Delete blog post
     */
    public function deleteBlogPost($postId, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("DELETE FROM blog_posts WHERE id = :id");
            $stmt->execute([':id' => (int)$postId]);

            return ['success' => true, 'message' => 'Blog post deleted'];

        } catch (Exception $e) {
            error_log('Delete Blog Post Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    // ==================== PROGRAMS ====================

    /**
     * Get programs
     */
    public function getPrograms() {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->query("SELECT * FROM programs WHERE status IN ('active', 'planned') ORDER BY start_date DESC");
            return ['success' => true, 'programs' => $stmt->fetchAll(PDO::FETCH_ASSOC)];

        } catch (Exception $e) {
            error_log('Get Programs Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Save program
     */
    public function saveProgram($data, $adminId) {
        try {
            $pdo = $this->db->getConnection();

            if (empty($data['program_name'])) {
                return ['success' => false, 'error' => 'Program name required'];
            }

            if (!empty($data['id'])) {
                $stmt = $pdo->prepare("
                    UPDATE programs 
                    SET program_name = :name, description = :desc, category = :category,
                        status = :status, budget = :budget
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['program_name']),
                    ':desc' => $data['description'] ?? '',
                    ':category' => sanitizeInput($data['category'] ?? ''),
                    ':status' => sanitizeInput($data['status'] ?? 'active'),
                    ':budget' => (float)($data['budget'] ?? 0),
                    ':id' => (int)$data['id']
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO programs (program_name, description, category, status, budget)
                    VALUES (:name, :desc, :category, :status, :budget)
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['program_name']),
                    ':desc' => $data['description'] ?? '',
                    ':category' => sanitizeInput($data['category'] ?? ''),
                    ':status' => sanitizeInput($data['status'] ?? 'active'),
                    ':budget' => (float)($data['budget'] ?? 0)
                ]);
            }

            return ['success' => true, 'message' => 'Program saved'];

        } catch (Exception $e) {
            error_log('Save Program Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Delete program
     */
    public function deleteProgram($programId, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("DELETE FROM programs WHERE id = :id");
            $stmt->execute([':id' => (int)$programId]);

            return ['success' => true, 'message' => 'Program deleted'];

        } catch (Exception $e) {
            error_log('Delete Program Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    // ==================== VOLUNTEERS ====================

    /**
     * Get volunteers
     */
    public function getVolunteers() {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->query("SELECT * FROM volunteers WHERE is_active = 1 ORDER BY name ASC");
            return ['success' => true, 'volunteers' => $stmt->fetchAll(PDO::FETCH_ASSOC)];

        } catch (Exception $e) {
            error_log('Get Volunteers Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Save volunteer
     */
    public function saveVolunteer($data, $adminId) {
        try {
            $pdo = $this->db->getConnection();

            if (empty($data['name'])) {
                return ['success' => false, 'error' => 'Name required'];
            }

            if (!empty($data['id'])) {
                $stmt = $pdo->prepare("
                    UPDATE volunteers 
                    SET name = :name, email = :email, phone = :phone, position = :position, bio = :bio, is_active = :active
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['name']),
                    ':email' => sanitizeEmail($data['email'] ?? ''),
                    ':phone' => sanitizePhoneNumber($data['phone'] ?? ''),
                    ':position' => sanitizeInput($data['position'] ?? ''),
                    ':bio' => $data['bio'] ?? '',
                    ':active' => isset($data['is_active']) ? 1 : 0,
                    ':id' => (int)$data['id']
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO volunteers (name, email, phone, position, bio, is_active)
                    VALUES (:name, :email, :phone, :position, :bio, 1)
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['name']),
                    ':email' => sanitizeEmail($data['email'] ?? ''),
                    ':phone' => sanitizePhoneNumber($data['phone'] ?? ''),
                    ':position' => sanitizeInput($data['position'] ?? ''),
                    ':bio' => $data['bio'] ?? ''
                ]);
            }

            return ['success' => true, 'message' => 'Volunteer saved'];

        } catch (Exception $e) {
            error_log('Save Volunteer Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Delete volunteer
     */
    public function deleteVolunteer($volunteerId, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("UPDATE volunteers SET is_active = 0 WHERE id = :id");
            $stmt->execute([':id' => (int)$volunteerId]);

            return ['success' => true, 'message' => 'Volunteer removed'];

        } catch (Exception $e) {
            error_log('Delete Volunteer Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    // ==================== RESOURCES ====================

    /**
     * Get resources
     */
    public function getResources() {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->query("SELECT * FROM resources WHERE is_published = 1 ORDER BY created_at DESC");
            return ['success' => true, 'resources' => $stmt->fetchAll(PDO::FETCH_ASSOC)];

        } catch (Exception $e) {
            error_log('Get Resources Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Save resource
     */
    public function saveResource($data, $adminId) {
        try {
            $pdo = $this->db->getConnection();

            if (empty($data['resource_name']) || empty($data['resource_url'])) {
                return ['success' => false, 'error' => 'Resource name and URL required'];
            }

            if (!empty($data['id'])) {
                $stmt = $pdo->prepare("
                    UPDATE resources 
                    SET resource_name = :name, resource_description = :desc, resource_type = :type,
                        resource_url = :url, category = :category
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['resource_name']),
                    ':desc' => sanitizeInput($data['resource_description'] ?? ''),
                    ':type' => sanitizeInput($data['resource_type'] ?? 'pdf'),
                    ':url' => sanitizeInput($data['resource_url']),
                    ':category' => sanitizeInput($data['category'] ?? ''),
                    ':id' => (int)$data['id']
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO resources (resource_name, resource_description, resource_type, resource_url, category, uploaded_by, is_published)
                    VALUES (:name, :desc, :type, :url, :category, :admin_id, 1)
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['resource_name']),
                    ':desc' => sanitizeInput($data['resource_description'] ?? ''),
                    ':type' => sanitizeInput($data['resource_type'] ?? 'pdf'),
                    ':url' => sanitizeInput($data['resource_url']),
                    ':category' => sanitizeInput($data['category'] ?? ''),
                    ':admin_id' => $adminId
                ]);
            }

            return ['success' => true, 'message' => 'Resource saved'];

        } catch (Exception $e) {
            error_log('Save Resource Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Delete resource
     */
    public function deleteResource($resourceId, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("DELETE FROM resources WHERE id = :id");
            $stmt->execute([':id' => (int)$resourceId]);

            return ['success' => true, 'message' => 'Resource deleted'];

        } catch (Exception $e) {
            error_log('Delete Resource Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    // ==================== EVENTS ====================

    /**
     * Get events
     */
    public function getEvents() {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->query("SELECT * FROM events WHERE status IN ('upcoming', 'ongoing') ORDER BY event_date ASC");
            return ['success' => true, 'events' => $stmt->fetchAll(PDO::FETCH_ASSOC)];

        } catch (Exception $e) {
            error_log('Get Events Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Save event
     */
    public function saveEvent($data, $adminId) {
        try {
            $pdo = $this->db->getConnection();

            if (empty($data['event_name']) || empty($data['event_date'])) {
                return ['success' => false, 'error' => 'Event name and date required'];
            }

            if (!empty($data['id'])) {
                $stmt = $pdo->prepare("
                    UPDATE events 
                    SET event_name = :name, event_description = :desc, event_date = :date,
                        event_location = :location, capacity = :capacity, status = :status
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['event_name']),
                    ':desc' => $data['event_description'] ?? '',
                    ':date' => sanitizeInput($data['event_date']),
                    ':location' => sanitizeInput($data['event_location'] ?? ''),
                    ':capacity' => (int)($data['capacity'] ?? 0),
                    ':status' => sanitizeInput($data['status'] ?? 'upcoming'),
                    ':id' => (int)$data['id']
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO events (event_name, event_description, event_date, event_location, capacity, status)
                    VALUES (:name, :desc, :date, :location, :capacity, :status)
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['event_name']),
                    ':desc' => $data['event_description'] ?? '',
                    ':date' => sanitizeInput($data['event_date']),
                    ':location' => sanitizeInput($data['event_location'] ?? ''),
                    ':capacity' => (int)($data['capacity'] ?? 0),
                    ':status' => sanitizeInput($data['status'] ?? 'upcoming')
                ]);
            }

            return ['success' => true, 'message' => 'Event saved'];

        } catch (Exception $e) {
            error_log('Save Event Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Delete event
     */
    public function deleteEvent($eventId, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("DELETE FROM events WHERE id = :id");
            $stmt->execute([':id' => (int)$eventId]);

            return ['success' => true, 'message' => 'Event deleted'];

        } catch (Exception $e) {
            error_log('Delete Event Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    // ==================== PARTNERSHIPS ====================

    /**
     * Get partnerships
     */
    public function getPartnerships() {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->query("SELECT * FROM partnerships WHERE is_active = 1 ORDER BY partner_name ASC");
            return ['success' => true, 'partnerships' => $stmt->fetchAll(PDO::FETCH_ASSOC)];

        } catch (Exception $e) {
            error_log('Get Partnerships Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Save partnership
     */
    public function savePartnership($data, $adminId) {
        try {
            $pdo = $this->db->getConnection();

            if (empty($data['partner_name'])) {
                return ['success' => false, 'error' => 'Partner name required'];
            }

            if (!empty($data['id'])) {
                $stmt = $pdo->prepare("
                    UPDATE partnerships 
                    SET partner_name = :name, partner_description = :desc, partner_website = :website,
                        partnership_type = :type, is_active = :active
                    WHERE id = :id
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['partner_name']),
                    ':desc' => sanitizeInput($data['partner_description'] ?? ''),
                    ':website' => sanitizeInput($data['partner_website'] ?? ''),
                    ':type' => sanitizeInput($data['partnership_type'] ?? ''),
                    ':active' => isset($data['is_active']) ? 1 : 0,
                    ':id' => (int)$data['id']
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO partnerships (partner_name, partner_description, partner_website, partnership_type, is_active)
                    VALUES (:name, :desc, :website, :type, 1)
                ");
                $stmt->execute([
                    ':name' => sanitizeInput($data['partner_name']),
                    ':desc' => sanitizeInput($data['partner_description'] ?? ''),
                    ':website' => sanitizeInput($data['partner_website'] ?? ''),
                    ':type' => sanitizeInput($data['partnership_type'] ?? '')
                ]);
            }

            return ['success' => true, 'message' => 'Partnership saved'];

        } catch (Exception $e) {
            error_log('Save Partnership Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Delete partnership
     */
    public function deletePartnership($partnershipId, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("UPDATE partnerships SET is_active = 0 WHERE id = :id");
            $stmt->execute([':id' => (int)$partnershipId]);

            return ['success' => true, 'message' => 'Partnership removed'];

        } catch (Exception $e) {
            error_log('Delete Partnership Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    // ==================== CONTACT SUBMISSIONS ====================

    /**
     * Get contact submissions
     */
    public function getContactSubmissions() {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->query("SELECT * FROM contact_submissions ORDER BY created_at DESC LIMIT 100");
            return ['success' => true, 'submissions' => $stmt->fetchAll(PDO::FETCH_ASSOC)];

        } catch (Exception $e) {
            error_log('Get Contact Submissions Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Mark submission as responded
     */
    public function markSubmissionResponded($submissionId, $response, $adminId) {
        try {
            $pdo = $this->db->getConnection();

            $stmt = $pdo->prepare("
                UPDATE contact_submissions 
                SET status = 'responded', response_message = :response, responded_by = :admin_id, responded_at = NOW()
                WHERE id = :id
            ");

            $stmt->execute([
                ':response' => sanitizeInput($response),
                ':admin_id' => $adminId,
                ':id' => (int)$submissionId
            ]);

            return ['success' => true, 'message' => 'Submission marked as responded'];

        } catch (Exception $e) {
            error_log('Mark Submission Responded Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    // ==================== HELPER FUNCTIONS ====================

    private function logAudit($adminId, $action, $tableName, $recordId, $oldValues, $newValues) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO audit_log (admin_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent)
                VALUES (:admin_id, :action, :table, :record_id, :old, :new, :ip, :agent)
            ");

            $stmt->execute([
                ':admin_id' => $adminId,
                ':action' => $action,
                ':table' => $tableName,
                ':record_id' => $recordId,
                ':old' => json_encode($oldValues),
                ':new' => json_encode($newValues),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                ':agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
        } catch (Exception $e) {
            error_log('Audit Log Error: ' . $e->getMessage());
        }
    }
}

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function sanitizeEmail($email) {
    return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
}

function sanitizePhoneNumber($phone) {
    return preg_replace('/[^0-9\+]/', '', trim($phone));
}
?>
