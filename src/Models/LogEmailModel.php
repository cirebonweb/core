<?php

namespace Cirebonweb\Models;

use CodeIgniter\Model;

class LogEmailModel extends Model
{
    protected $table            = 'log_email';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'object';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['admin', 'tipe', 'template', 'email', 'judul', 'render', 'status', 'error', 'created_at'];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = false;
    protected $deletedField  = false;

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    public function cekNull()
    {
        return $this->select('id')->limit(1)->get()->getRow();
    }

    /**
	 * Query dasar untuk tabel server side /vendor/log-email.
	 * @var \CodeIgniter\Database\BaseConnection $db
	 */
	public function tabel()
	{
		return $this->db->table('log_email')->select('*');
	}
}