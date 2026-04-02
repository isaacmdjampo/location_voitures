<?php

namespace App\Models;

use App\Utils\Database;

abstract class Model
{
    protected $table;
    protected $fillable = [];
    protected $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function all()
    {
        return $this->db->fetchAll("SELECT * FROM {$this->table}");
    }

    public function find($id)
    {
        return $this->db->fetch("SELECT * FROM {$this->table} WHERE id = ?", [$id]);
    }

    public function create($data)
    {
        $filtered = array_intersect_key($data, array_flip($this->fillable));
        return $this->db->insert($this->table, $filtered);
    }

    public function update($id, $data)
    {
        $filtered = array_intersect_key($data, array_flip($this->fillable));
        return $this->db->update($this->table, $filtered, 'id = ?', [$id]);
    }

    public function delete($id)
    {
        return $this->db->delete($this->table, 'id = ?', [$id]);
    }

    public function where($column, $operator, $value)
    {
        return $this->db->fetch("SELECT * FROM {$this->table} WHERE $column $operator ?", [$value]);
    }

    public function whereAll($column, $operator, $value)
    {
        return $this->db->fetchAll("SELECT * FROM {$this->table} WHERE $column $operator ?", [$value]);
    }
}
