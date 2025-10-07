<?php
/**
 * Document Model Class
 * 
 * Handles document storage and management (flyers, COI, W-9, pilot agreements)
 */

require_once __DIR__ . '/Database.php';

class Document {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Upload and store a document
     * 
     * @param array $file $_FILES array element
     * @param string $documentType Type of document
     * @param int $leadId Lead ID (optional, null for templates)
     * @param string $documentName Custom document name
     * @return int|bool Document ID or false
     */
    public function upload($file, $documentType, $leadId = null, $documentName = null) {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return false;
        }
        
        // Validate file size
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            return false;
        }
        
        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $documentType . '_' . time() . '_' . uniqid() . '.' . $extension;
        $filepath = DOCUMENT_DIR . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return $this->db->insert('documents', [
                'lead_id' => $leadId,
                'document_type' => $documentType,
                'document_name' => $documentName ?? $file['name'],
                'file_path' => $filename,
                'file_size' => $file['size'],
                'mime_type' => $file['type'],
                'is_template' => $leadId === null ? 1 : 0
            ]);
        }
        
        return false;
    }
    
    /**
     * Get document by ID
     * 
     * @param int $id Document ID
     * @return array|null Document data
     */
    public function getById($id) {
        return $this->db->selectOne(
            "SELECT * FROM documents WHERE id = :id",
            ['id' => $id]
        );
    }
    
    /**
     * Get documents for a lead
     * 
     * @param int $leadId Lead ID
     * @param string $type Document type filter (optional)
     * @return array Documents
     */
    public function getByLead($leadId, $type = null) {
        if ($type) {
            return $this->db->select(
                "SELECT * FROM documents WHERE lead_id = :lead_id AND document_type = :type ORDER BY created_at DESC",
                ['lead_id' => $leadId, 'type' => $type]
            );
        }
        
        return $this->db->select(
            "SELECT * FROM documents WHERE lead_id = :lead_id ORDER BY created_at DESC",
            ['lead_id' => $leadId]
        );
    }
    
    /**
     * Get template documents (not associated with a specific lead)
     * 
     * @param string $type Document type filter (optional)
     * @return array Template documents
     */
    public function getTemplates($type = null) {
        if ($type) {
            return $this->db->select(
                "SELECT * FROM documents WHERE is_template = 1 AND document_type = :type ORDER BY created_at DESC",
                ['type' => $type]
            );
        }
        
        return $this->db->select(
            "SELECT * FROM documents WHERE is_template = 1 ORDER BY document_type, created_at DESC"
        );
    }
    
    /**
     * Get all documents by type
     * 
     * @param string $type Document type
     * @return array Documents
     */
    public function getByType($type) {
        return $this->db->select(
            "SELECT * FROM documents WHERE document_type = :type ORDER BY created_at DESC",
            ['type' => $type]
        );
    }
    
    /**
     * Get document file path
     * 
     * @param int $id Document ID
     * @return string|null Full file path
     */
    public function getFilePath($id) {
        $doc = $this->getById($id);
        if ($doc) {
            return DOCUMENT_DIR . $doc['file_path'];
        }
        return null;
    }
    
    /**
     * Download document (output headers and file)
     * 
     * @param int $id Document ID
     * @return bool Success status
     */
    public function download($id) {
        $doc = $this->getById($id);
        if (!$doc) {
            return false;
        }
        
        $filepath = DOCUMENT_DIR . $doc['file_path'];
        if (!file_exists($filepath)) {
            return false;
        }
        
        header('Content-Type: ' . $doc['mime_type']);
        header('Content-Disposition: attachment; filename="' . $doc['document_name'] . '"');
        header('Content-Length: ' . $doc['file_size']);
        readfile($filepath);
        exit;
    }
    
    /**
     * Copy template document for a specific lead
     * 
     * @param int $templateId Template document ID
     * @param int $leadId Lead ID
     * @return int|bool New document ID or false
     */
    public function copyTemplate($templateId, $leadId) {
        $template = $this->getById($templateId);
        if (!$template || !$template['is_template']) {
            return false;
        }
        
        $sourcePath = DOCUMENT_DIR . $template['file_path'];
        if (!file_exists($sourcePath)) {
            return false;
        }
        
        // Generate new filename
        $extension = pathinfo($template['file_path'], PATHINFO_EXTENSION);
        $newFilename = $template['document_type'] . '_lead_' . $leadId . '_' . time() . '.' . $extension;
        $destPath = DOCUMENT_DIR . $newFilename;
        
        if (copy($sourcePath, $destPath)) {
            return $this->db->insert('documents', [
                'lead_id' => $leadId,
                'document_type' => $template['document_type'],
                'document_name' => $template['document_name'],
                'file_path' => $newFilename,
                'file_size' => $template['file_size'],
                'mime_type' => $template['mime_type'],
                'is_template' => 0
            ]);
        }
        
        return false;
    }
    
    /**
     * Delete document
     * 
     * @param int $id Document ID
     * @return bool Success status
     */
    public function delete($id) {
        $doc = $this->getById($id);
        if (!$doc) {
            return false;
        }
        
        // Delete physical file
        $filepath = DOCUMENT_DIR . $doc['file_path'];
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        
        return $this->db->delete('documents', 'id = :id', ['id' => $id]);
    }
    
    /**
     * Get pilot pack documents (COI, W-9, pilot agreement, flyer)
     * 
     * @param int $leadId Lead ID (null for templates)
     * @return array Pilot pack documents
     */
    public function getPilotPack($leadId = null) {
        $types = ['coi', 'w9', 'pilot_agreement', 'flyer'];
        $documents = [];
        
        foreach ($types as $type) {
            if ($leadId) {
                $doc = $this->db->selectOne(
                    "SELECT * FROM documents WHERE lead_id = :lead_id AND document_type = :type ORDER BY created_at DESC LIMIT 1",
                    ['lead_id' => $leadId, 'type' => $type]
                );
            } else {
                $doc = $this->db->selectOne(
                    "SELECT * FROM documents WHERE is_template = 1 AND document_type = :type ORDER BY created_at DESC LIMIT 1",
                    ['type' => $type]
                );
            }
            
            if ($doc) {
                $documents[$type] = $doc;
            }
        }
        
        return $documents;
    }
    
    /**
     * Update document metadata
     * 
     * @param int $id Document ID
     * @param array $data Data to update
     * @return bool Success status
     */
    public function update($id, $data) {
        return $this->db->update('documents', $data, 'id = :id', ['id' => $id]);
    }
}
