<?php

class EndpointModel extends BaseModel {
  protected $table = 'endpoints';

  public function getByPathAndProjectId($path, $projectId) {
    $this->db->query('SELECT * FROM endpoints WHERE path = :path AND project_id = :project_id LIMIT 1');
    $this->db->bind('path', $path);
    $this->db->bind('project_id', $projectId);
    return $this->db->single();
  }

  public function getAllByProjectId($projectId) {
    $this->db->query('
        SELECT e.*, 
               (SELECT COUNT(id) FROM payloads p WHERE p.endpoint_id = e.id) as payload_count 
        FROM endpoints e 
        WHERE e.project_id = :project_id 
        ORDER BY e.created_at DESC
    ');
    $this->db->bind('project_id', $projectId);
    return $this->db->getAll();
  }

  // Mengembalikan [baris pada halaman ini, jumlah seluruh hasil]
  public function findForProject($projectId, $limit, $offset, $referer = '', $keyword = '', $inBody = false) {
    $sql = 'SET STATEMENT max_statement_time=8 FOR SELECT e.id FROM endpoints e WHERE e.project_id = :project_id';
    if ($keyword !== '') {
      $sql .= ' AND (e.path LIKE :kw OR e.label LIKE :kw';
      // Memindai semua isi terlalu berat, jadi pencarian isi dibatasi 7 hari terakhir.
      if ($inBody) $sql .= ' OR EXISTS (SELECT 1 FROM payloads b WHERE b.endpoint_id = e.id AND b.last_seen >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        AND (b.response_body COLLATE utf8mb4_general_ci LIKE :kw OR b.request_body COLLATE utf8mb4_general_ci LIKE :kw))';
      $sql .= ')';
    }
    if ($referer !== '') $sql .= ' AND EXISTS (SELECT 1 FROM payloads r WHERE r.endpoint_id = e.id AND SUBSTRING_INDEX(r.referer, "?", 1) = :referer)';
    $this->db->query($sql . ' ORDER BY e.created_at DESC, e.id DESC');
    $this->db->bind('project_id', (int) $projectId);
    if ($keyword !== '') $this->db->bind('kw', '%' . addcslashes($keyword, '\\%_') . '%');
    if ($referer !== '') $this->db->bind('referer', $referer);
    $ids = array_map('intval', array_column($this->db->getAll(), 'id'));
    $page = array_slice($ids, $offset, $limit);
    if (!$page) return [[], count($ids)];
    $this->db->query('SELECT e.*, (SELECT COUNT(p.id) FROM payloads p WHERE p.endpoint_id = e.id) AS payload_count
      FROM endpoints e WHERE e.id IN (' . implode(',', $page) . ') ORDER BY e.created_at DESC, e.id DESC');
    return [$this->db->getAll(), count($ids)];
  }

  public function createEndpoint($data) {
    $this->insert($data);
    return $this->db->lastId();
  }

  public function updateEndpoint($id, $data) {
    return $this->update($id, $data);
  }

  public function clearByProjectId($projectId) {
    // Hapus payloads terlebih dahulu
    $this->db->query('DELETE FROM payloads WHERE endpoint_id IN (SELECT id FROM endpoints WHERE project_id = :project_id)');
    $this->db->bind('project_id', $projectId);
    $this->db->exe();

    // Hapus endpoints
    $this->db->query('DELETE FROM endpoints WHERE project_id = :project_id');
    $this->db->bind('project_id', $projectId);
    $this->db->exe();
    
    return true;
  }
}
