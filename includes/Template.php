<?php
/**
 * Template Model Class
 * 
 * Handles email, call script, and DM templates with variable replacement
 */

require_once __DIR__ . '/Database.php';

class Template {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Create a new template
     * 
     * @param array $data Template data
     * @return int|bool Template ID or false
     */
    public function create($data) {
        $required = ['template_type', 'template_name', 'content'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return false;
            }
        }
        
        return $this->db->insert('templates', $data);
    }
    
    /**
     * Get template by ID
     * 
     * @param int $id Template ID
     * @return array|null Template data
     */
    public function getById($id) {
        return $this->db->selectOne(
            "SELECT * FROM templates WHERE id = :id",
            ['id' => $id]
        );
    }
    
    /**
     * Get all templates by type
     * 
     * @param string $type Template type
     * @return array Templates
     */
    public function getByType($type) {
        return $this->db->select(
            "SELECT * FROM templates WHERE template_type = :type AND is_active = 1 ORDER BY template_name ASC",
            ['type' => $type]
        );
    }
    
    /**
     * Get all active templates
     * 
     * @return array All templates grouped by type
     */
    public function getAll() {
        $templates = $this->db->select(
            "SELECT * FROM templates WHERE is_active = 1 ORDER BY template_type, template_name ASC"
        );
        
        // Group by type
        $grouped = [];
        foreach ($templates as $template) {
            $type = $template['template_type'];
            if (!isset($grouped[$type])) {
                $grouped[$type] = [];
            }
            $grouped[$type][] = $template;
        }
        
        return $grouped;
    }
    
    /**
     * Render template with lead data
     * 
     * @param int $templateId Template ID
     * @param array $leadData Lead data for variable replacement
     * @return array Rendered template (subject and content)
     */
    public function render($templateId, $leadData) {
        $template = $this->getById($templateId);
        if (!$template) {
            return null;
        }
        
        $subject = $this->replaceVariables($template['subject'], $leadData);
        $content = $this->replaceVariables($template['content'], $leadData);
        
        // Increment usage count
        $this->db->execute(
            "UPDATE templates SET usage_count = usage_count + 1 WHERE id = :id",
            ['id' => $templateId]
        );
        
        return [
            'subject' => $subject,
            'content' => $content,
            'template_type' => $template['template_type']
        ];
    }
    
    /**
     * Replace variables in template text
     * 
     * @param string $text Template text
     * @param array $data Data for replacement
     * @return string Processed text
     */
    private function replaceVariables($text, $data) {
        if (empty($text)) {
            return $text;
        }
        
        // Standard replacements
        $replacements = [
            '{{venue_name}}' => $data['venue_name'] ?? '',
            '{{decision_maker}}' => $data['decision_maker'] ?? '',
            '{{city}}' => $data['city'] ?? '',
            '{{foot_traffic}}' => number_format($data['foot_traffic_estimate'] ?? 0),
            '{{venue_type}}' => $data['venue_type'] ?? '',
            '{{email}}' => $data['email'] ?? '',
            '{{phone}}' => $data['phone'] ?? '',
            '{{last_contact_date}}' => $data['last_contact_date'] ?? date('Y-m-d')
        ];
        
        foreach ($replacements as $variable => $value) {
            $text = str_replace($variable, $value, $text);
        }
        
        return $text;
    }
    
    /**
     * Update template
     * 
     * @param int $id Template ID
     * @param array $data Data to update
     * @return bool Success status
     */
    public function update($id, $data) {
        return $this->db->update('templates', $data, 'id = :id', ['id' => $id]);
    }
    
    /**
     * Delete template (soft delete by marking inactive)
     * 
     * @param int $id Template ID
     * @return bool Success status
     */
    public function delete($id) {
        return $this->update($id, ['is_active' => 0]);
    }
    
    /**
     * Get template usage statistics
     * 
     * @return array Usage stats
     */
    public function getUsageStats() {
        return $this->db->select(
            "SELECT template_type, template_name, usage_count 
             FROM templates 
             WHERE is_active = 1 
             ORDER BY usage_count DESC 
             LIMIT 10"
        );
    }
    
    /**
     * Extract variables from template content
     * 
     * @param string $content Template content
     * @return array List of variables found
     */
    public function extractVariables($content) {
        preg_match_all('/\{\{([^}]+)\}\}/', $content, $matches);
        return array_unique($matches[1]);
    }
    
    /**
     * Validate template has all required variables
     * 
     * @param string $content Template content
     * @param array $requiredVars Required variables
     * @return array Missing variables
     */
    public function validateVariables($content, $requiredVars) {
        $found = $this->extractVariables($content);
        return array_diff($requiredVars, $found);
    }
}
