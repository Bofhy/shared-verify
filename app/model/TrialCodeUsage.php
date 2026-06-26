<?php

namespace app\model;

use think\Model;

class TrialCodeUsage extends Model
{
    protected $table = 'trial_code_usage';
    protected $pk = 'id';
    protected $autoWriteTimestamp = 'datetime';
    protected $createTime = 'created_at';
    protected $updateTime = false;

    protected $field = [
        'id'            => 'int',
        'trial_code_id' => 'int',
        'user_id'       => 'int',
        'software_id'   => 'string',
        'machine_code'  => 'string',
        'phone'         => 'string',
        'activation_id' => 'int',
        'expire_at'     => 'datetime',
        'created_at'    => 'datetime',
    ];

    public function trialCode()
    {
        return $this->belongsTo(TrialCode::class, 'trial_code_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function activation()
    {
        return $this->belongsTo(Activation::class, 'activation_id', 'id');
    }

    public function isExpired(): bool
    {
        return strtotime($this->getAttr('expire_at')) < time();
    }
}
