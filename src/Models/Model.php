<?php
namespace App\Models;

abstract class Model {
    protected $db;
    protected $table;
    protected $primaryKey = 'id';
    protected $fillable = [];
    protected $hidden = [];
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    /**
     * Find record by ID
     */
    public function find($id) {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        
        return $data ? $this->hideFields($data) : null;
    }
    
    /**
     * Find record by column value
     */
    public function findBy($column, $value) {
        $sql = "SELECT * FROM {$this->table} WHERE {$column} = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("s", $value);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        
        return $data ? $this->hideFields($data) : null;
    }
    
    /**
     * Get all records
     */
    public function all($orderBy = null, $direction = 'ASC') {
        $sql = "SELECT * FROM {$this->table}";
        
        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy} {$direction}";
        }
        
        $result = $this->db->query($sql);
        $records = [];
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $records[] = $this->hideFields($row);
            }
        }
        
        return $records;
    }
    
    /**
     * Get records with WHERE condition
     */
    public function where($conditions, $orderBy = null, $direction = 'ASC') {
        $sql = "SELECT * FROM {$this->table} WHERE ";
        $whereClauses = [];
        $values = [];
        $types = '';
        
        foreach ($conditions as $column => $value) {
            $whereClauses[] = "{$column} = ?";
            $values[] = $value;
            $types .= is_int($value) ? 'i' : 's';
        }
        
        $sql .= implode(' AND ', $whereClauses);
        
        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy} {$direction}";
        }
        
        $stmt = $this->db->prepare($sql);
        
        if (!empty($values)) {
            $stmt->bind_param($types, ...$values);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $records = [];
        
        while ($row = $result->fetch_assoc()) {
            $records[] = $this->hideFields($row);
        }
        
        $stmt->close();
        return $records;
    }
    
    /**
     * Create new record
     */
    public function create($data) {
        // Filter only fillable fields
        $data = $this->filterFillable($data);
        
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $stmt = $this->db->prepare($sql);
        
        // Bind parameters
        $types = '';
        $values = [];
        foreach ($data as $value) {
            $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
            $values[] = $value;
        }
        
        $stmt->bind_param($types, ...$values);
        
        if ($stmt->execute()) {
            $id = $stmt->insert_id;
            $stmt->close();
            return $this->find($id);
        }
        
        $stmt->close();
        return false;
    }
    
    /**
     * Update record
     */
    public function update($id, $data) {
        // Filter only fillable fields
        $data = $this->filterFillable($data);
        
        $setClauses = [];
        foreach (array_keys($data) as $column) {
            $setClauses[] = "{$column} = ?";
        }
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $setClauses) . 
               " WHERE {$this->primaryKey} = ?";
        
        $stmt = $this->db->prepare($sql);
        
        // Bind parameters
        $types = '';
        $values = [];
        foreach ($data as $value) {
            $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
            $values[] = $value;
        }
        $types .= 'i';
        $values[] = $id;
        
        $stmt->bind_param($types, ...$values);
        
        $success = $stmt->execute();
        $stmt->close();
        
        return $success ? $this->find($id) : false;
    }
    
    /**
     * Delete record
     */
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        $success = $stmt->execute();
        $stmt->close();
        
        return $success;
    }
    
    /**
     * Count records
     */
    public function count($conditions = []) {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        
        if (!empty($conditions)) {
            $sql .= " WHERE ";
            $whereClauses = [];
            $values = [];
            $types = '';
            
            foreach ($conditions as $column => $value) {
                $whereClauses[] = "{$column} = ?";
                $values[] = $value;
                $types .= is_int($value) ? 'i' : 's';
            }
            
            $sql .= implode(' AND ', $whereClauses);
            
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$values);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }
        
        $row = $result->fetch_assoc();
        return (int)$row['total'];
    }
    
    /**
     * Execute raw query
     */
    public function query($sql, $params = []) {
        if (empty($params)) {
            $result = $this->db->query($sql);
            $records = [];
            
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $records[] = $row;
                }
            }
            
            return $records;
        }
        
        $stmt = $this->db->prepare($sql);
        
        // Detect types
        $types = '';
        foreach ($params as $param) {
            $types .= is_int($param) ? 'i' : (is_float($param) ? 'd' : 's');
        }
        
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $records = [];
        
        while ($row = $result->fetch_assoc()) {
            $records[] = $row;
        }
        
        $stmt->close();
        return $records;
    }
    
    /**
     * Filter data to only fillable fields
     */
    protected function filterFillable($data) {
        if (empty($this->fillable)) {
            return $data;
        }
        
        return array_intersect_key($data, array_flip($this->fillable));
    }
    
    /**
     * Hide sensitive fields from output
     */
    protected function hideFields($data) {
        if (empty($this->hidden) || !$data) {
            return $data;
        }
        
        foreach ($this->hidden as $field) {
            unset($data[$field]);
        }
        
        return $data;
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->db->begin_transaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        return $this->db->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        return $this->db->rollback();
    }
}