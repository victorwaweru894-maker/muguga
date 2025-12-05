<?php
/**
 * Advanced Content Manager Class
 * Handles all CRUD operations for all page content types
 */

class AdvancedContentManager {
    private $db;
    private $adminId;
    
    public function __construct($database, $adminId) {
        $this->db = $database;
        $this->adminId = $adminId;
    }
    
    // Educational Materials Methods
    public function createEducationalMaterial($data) {
        $stmt = $this->db->prepare("
            INSERT INTO educational_materials 
            (title, description, content, category, author, is_published, is_featured, meta_keywords, meta_description, created_by, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['title'], $data['description'], $data['content'],
            $data['category'], $data['author'], $data['is_published'] ?? 0,
            $data['is_featured'] ?? 0, $data['meta_keywords'], $data['meta_description'],
            $this->adminId, $this->adminId
        ]);
    }
    
    public function updateEducationalMaterial($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE educational_materials 
            SET title = ?, description = ?, content = ?, category = ?, author = ?, 
                is_published = ?, is_featured = ?, meta_keywords = ?, meta_description = ?, updated_by = ?, updated_date = NOW()
            WHERE id = ? AND created_by = ?
        ");
        return $stmt->execute([
            $data['title'], $data['description'], $data['content'],
            $data['category'], $data['author'], $data['is_published'] ?? 0,
            $data['is_featured'] ?? 0, $data['meta_keywords'], $data['meta_description'],
            $this->adminId, $id, $this->adminId
        ]);
    }
    
    public function deleteEducationalMaterial($id) {
        $stmt = $this->db->prepare("DELETE FROM educational_materials WHERE id = ? AND created_by = ?");
        return $stmt->execute([$id, $this->adminId]);
    }
    
    public function getEducationalMaterial($id) {
        $stmt = $this->db->prepare("SELECT * FROM educational_materials WHERE id = ? AND created_by = ?");
        $stmt->execute([$id, $this->adminId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getAllEducationalMaterials($limit = 50, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT * FROM educational_materials WHERE created_by = ? 
            ORDER BY created_at DESC LIMIT ? OFFSET ?
        ");
        $stmt->execute([$this->adminId, $limit, $offset]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Blogs Methods
    public function createBlogPost($data) {
        $slug = $this->generateSlug($data['title']);
        $stmt = $this->db->prepare("
            INSERT INTO blogs_and_news 
            (title, slug, excerpt, content, category, author_name, author_email, is_published, is_featured, tags, meta_keywords, meta_description, created_by, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['title'], $slug, $data['excerpt'], $data['content'],
            $data['category'], $data['author_name'], $data['author_email'],
            $data['is_published'] ?? 0, $data['is_featured'] ?? 0,
            $data['tags'], $data['meta_keywords'], $data['meta_description'],
            $this->adminId, $this->adminId
        ]);
    }
    
    public function updateBlogPost($id, $data) {
        $slug = $this->generateSlug($data['title']);
        $stmt = $this->db->prepare("
            UPDATE blogs_and_news 
            SET title = ?, slug = ?, excerpt = ?, content = ?, category = ?, author_name = ?, author_email = ?,
                is_published = ?, is_featured = ?, tags = ?, meta_keywords = ?, meta_description = ?, updated_by = ?, publish_date = NOW()
            WHERE id = ? AND created_by = ?
        ");
        return $stmt->execute([
            $data['title'], $slug, $data['excerpt'], $data['content'],
            $data['category'], $data['author_name'], $data['author_email'],
            $data['is_published'] ?? 0, $data['is_featured'] ?? 0,
            $data['tags'], $data['meta_keywords'], $data['meta_description'],
            $this->adminId, $id, $this->adminId
        ]);
    }
    
    public function deleteBlogPost($id) {
        $stmt = $this->db->prepare("DELETE FROM blogs_and_news WHERE id = ? AND created_by = ?");
        return $stmt->execute([$id, $this->adminId]);
    }
    
    public function getBlogPost($id) {
        $stmt = $this->db->prepare("SELECT * FROM blogs_and_news WHERE id = ? AND created_by = ?");
        $stmt->execute([$id, $this->adminId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getAllBlogPosts($limit = 50, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT * FROM blogs_and_news WHERE created_by = ? 
            ORDER BY publish_date DESC LIMIT ? OFFSET ?
        ");
        $stmt->execute([$this->adminId, $limit, $offset]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // FAQs Methods
    public function createFAQ($data) {
        $stmt = $this->db->prepare("
            INSERT INTO faqs (question, answer, category, display_order, is_published, created_by, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['question'], $data['answer'], $data['category'],
            $data['display_order'] ?? 0, $data['is_published'] ?? 1,
            $this->adminId, $this->adminId
        ]);
    }
    
    public function updateFAQ($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE faqs 
            SET question = ?, answer = ?, category = ?, display_order = ?, is_published = ?, updated_by = ?, updated_date = NOW()
            WHERE id = ? AND created_by = ?
        ");
        return $stmt->execute([
            $data['question'], $data['answer'], $data['category'],
            $data['display_order'] ?? 0, $data['is_published'] ?? 1,
            $this->adminId, $id, $this->adminId
        ]);
    }
    
    public function deleteFAQ($id) {
        $stmt = $this->db->prepare("DELETE FROM faqs WHERE id = ? AND created_by = ?");
        return $stmt->execute([$id, $this->adminId]);
    }
    
    public function getFAQ($id) {
        $stmt = $this->db->prepare("SELECT * FROM faqs WHERE id = ? AND created_by = ?");
        $stmt->execute([$id, $this->adminId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getAllFAQs($limit = 50, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT * FROM faqs WHERE created_by = ? 
            ORDER BY category, display_order LIMIT ? OFFSET ?
        ");
        $stmt->execute([$this->adminId, $limit, $offset]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Downloads Methods
    public function createDownload($data) {
        $stmt = $this->db->prepare("
            INSERT INTO downloads 
            (title, description, category, version, file_url, file_type, display_order, is_published, is_featured, requires_login, system_requirements, changelog, meta_keywords, meta_description, created_by, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['title'], $data['description'], $data['category'],
            $data['version'], $data['file_url'], $data['file_type'],
            $data['display_order'] ?? 0, $data['is_published'] ?? 1,
            $data['is_featured'] ?? 0, $data['requires_login'] ?? 0,
            $data['system_requirements'], $data['changelog'],
            $data['meta_keywords'], $data['meta_description'],
            $this->adminId, $this->adminId
        ]);
    }
    
    public function updateDownload($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE downloads 
            SET title = ?, description = ?, category = ?, version = ?, file_url = ?, file_type = ?, display_order = ?, 
                is_published = ?, is_featured = ?, requires_login = ?, system_requirements = ?, changelog = ?,
                meta_keywords = ?, meta_description = ?, updated_by = ?, updated_date = NOW()
            WHERE id = ? AND created_by = ?
        ");
        return $stmt->execute([
            $data['title'], $data['description'], $data['category'],
            $data['version'], $data['file_url'], $data['file_type'],
            $data['display_order'] ?? 0, $data['is_published'] ?? 1,
            $data['is_featured'] ?? 0, $data['requires_login'] ?? 0,
            $data['system_requirements'], $data['changelog'],
            $data['meta_keywords'], $data['meta_description'],
            $this->adminId, $id, $this->adminId
        ]);
    }
    
    public function deleteDownload($id) {
        $stmt = $this->db->prepare("DELETE FROM downloads WHERE id = ? AND created_by = ?");
        return $stmt->execute([$id, $this->adminId]);
    }
    
    public function getDownload($id) {
        $stmt = $this->db->prepare("SELECT * FROM downloads WHERE id = ? AND created_by = ?");
        $stmt->execute([$id, $this->adminId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getAllDownloads($limit = 50, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT * FROM downloads WHERE created_by = ? 
            ORDER BY display_order, release_date DESC LIMIT ? OFFSET ?
        ");
        $stmt->execute([$this->adminId, $limit, $offset]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Footer Links Methods
    public function createFooterLink($data) {
        $stmt = $this->db->prepare("
            INSERT INTO footer_links 
            (section_name, link_title, link_url, display_order, link_type, is_active, target_blank, icon_class, created_by, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['section_name'], $data['link_title'], $data['link_url'],
            $data['display_order'] ?? 0, $data['link_type'] ?? 'internal',
            $data['is_active'] ?? 1, $data['target_blank'] ?? 0,
            $data['icon_class'], $this->adminId, $this->adminId
        ]);
    }
    
    public function updateFooterLink($id, $data) {
        $stmt = $this->db->prepare("
            UPDATE footer_links 
            SET section_name = ?, link_title = ?, link_url = ?, display_order = ?, link_type = ?, is_active = ?, target_blank = ?, icon_class = ?, updated_by = ?, updated_date = NOW()
            WHERE id = ?
        ");
        return $stmt->execute([
            $data['section_name'], $data['link_title'], $data['link_url'],
            $data['display_order'] ?? 0, $data['link_type'] ?? 'internal',
            $data['is_active'] ?? 1, $data['target_blank'] ?? 0,
            $data['icon_class'], $this->adminId, $id
        ]);
    }
    
    public function deleteFooterLink($id) {
        $stmt = $this->db->prepare("DELETE FROM footer_links WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    public function getFooterLink($id) {
        $stmt = $this->db->prepare("SELECT * FROM footer_links WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getAllFooterLinks() {
        $stmt = $this->db->prepare("SELECT * FROM footer_links ORDER BY section_name, display_order");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Helper Methods
    private function generateSlug($title) {
        return strtolower(preg_replace('/[^a-z0-9]+/', '-', trim(preg_replace('/[^a-z0-9\s]/i', '', $title), '-')));
    }
    
    public function getContentStatistics() {
        $stats = [];
        
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM educational_materials WHERE created_by = ?");
        $stmt->execute([$this->adminId]);
        $stats['materials'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM blogs_and_news WHERE created_by = ?");
        $stmt->execute([$this->adminId]);
        $stats['blogs'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM faqs WHERE created_by = ?");
        $stmt->execute([$this->adminId]);
        $stats['faqs'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM downloads WHERE created_by = ?");
        $stmt->execute([$this->adminId]);
        $stats['downloads'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        return $stats;
    }
}
?>
