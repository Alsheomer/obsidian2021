<?php
/**
 * Meeting Detail Model Class
 * 
 * Handles meeting-specific data (photos, measurements, ROI, etc.)
 */

require_once __DIR__ . '/Database.php';

class MeetingDetail {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Create meeting detail record
     * 
     * @param array $data Meeting detail data
     * @return int|bool Meeting detail ID or false
     */
    public function create($data) {
        $required = ['lead_id'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return false;
            }
        }
        
        return $this->db->insert('meeting_details', $data);
    }
    
    /**
     * Get meeting detail by ID
     * 
     * @param int $id Meeting detail ID
     * @return array|null Meeting detail data
     */
    public function getById($id) {
        return $this->db->selectOne(
            "SELECT * FROM meeting_details WHERE id = :id",
            ['id' => $id]
        );
    }
    
    /**
     * Get meeting details for a lead
     * 
     * @param int $leadId Lead ID
     * @return array Meeting details
     */
    public function getByLead($leadId) {
        return $this->db->select(
            "SELECT * FROM meeting_details WHERE lead_id = :lead_id ORDER BY meeting_date DESC",
            ['lead_id' => $leadId]
        );
    }
    
    /**
     * Get latest meeting detail for a lead
     * 
     * @param int $leadId Lead ID
     * @return array|null Latest meeting detail
     */
    public function getLatestByLead($leadId) {
        return $this->db->selectOne(
            "SELECT * FROM meeting_details WHERE lead_id = :lead_id ORDER BY meeting_date DESC LIMIT 1",
            ['lead_id' => $leadId]
        );
    }
    
    /**
     * Update meeting detail
     * 
     * @param int $id Meeting detail ID
     * @param array $data Data to update
     * @return bool Success status
     */
    public function update($id, $data) {
        return $this->db->update('meeting_details', $data, 'id = :id', ['id' => $id]);
    }
    
    /**
     * Save discovery answers
     * 
     * @param int $id Meeting detail ID
     * @param array $answers Discovery Q&A array
     * @return bool Success status
     */
    public function saveDiscoveryAnswers($id, $answers) {
        return $this->update($id, [
            'discovery_answers' => json_encode($answers)
        ]);
    }
    
    /**
     * Save ROI calculation
     * 
     * @param int $id Meeting detail ID
     * @param array $roiData ROI calculation data
     * @return bool Success status
     */
    public function saveROICalculation($id, $roiData) {
        return $this->update($id, [
            'roi_calculation' => json_encode($roiData)
        ]);
    }
    
    /**
     * Upload and save spot photo
     * 
     * @param int $id Meeting detail ID
     * @param array $file $_FILES array element
     * @return bool Success status
     */
    public function uploadSpotPhoto($id, $file) {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return false;
        }
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!in_array($file['type'], $allowedTypes)) {
            return false;
        }
        
        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'spot_' . $id . '_' . time() . '.' . $extension;
        $filepath = UPLOAD_DIR . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return $this->update($id, [
                'proposed_spot_photo' => $filename
            ]);
        }
        
        return false;
    }
    
    /**
     * Mark pilot as sent
     * 
     * @param int $id Meeting detail ID
     * @return bool Success status
     */
    public function markPilotSent($id) {
        return $this->update($id, [
            'pilot_sent' => 1,
            'pilot_sent_date' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Get meetings pending pilot send
     * 
     * @return array Meetings without pilot sent
     */
    public function getPendingPilots() {
        $query = "
            SELECT md.*, l.venue_name, l.decision_maker, l.email
            FROM meeting_details md
            JOIN leads l ON md.lead_id = l.id
            WHERE md.pilot_sent = 0
            ORDER BY md.meeting_date DESC
        ";
        
        return $this->db->select($query);
    }
    
    /**
     * Get discovery answers decoded
     * 
     * @param int $id Meeting detail ID
     * @return array|null Discovery answers
     */
    public function getDiscoveryAnswers($id) {
        $detail = $this->getById($id);
        if ($detail && $detail['discovery_answers']) {
            return json_decode($detail['discovery_answers'], true);
        }
        return null;
    }
    
    /**
     * Get ROI calculation decoded
     * 
     * @param int $id Meeting detail ID
     * @return array|null ROI data
     */
    public function getROICalculation($id) {
        $detail = $this->getById($id);
        if ($detail && $detail['roi_calculation']) {
            return json_decode($detail['roi_calculation'], true);
        }
        return null;
    }
    
    /**
     * Delete meeting detail
     * 
     * @param int $id Meeting detail ID
     * @return bool Success status
     */
    public function delete($id) {
        // Delete associated photo if exists
        $detail = $this->getById($id);
        if ($detail && $detail['proposed_spot_photo']) {
            $filepath = UPLOAD_DIR . $detail['proposed_spot_photo'];
            if (file_exists($filepath)) {
                unlink($filepath);
            }
        }
        
        return $this->db->delete('meeting_details', 'id = :id', ['id' => $id]);
    }
}
