<?php

declare(strict_types=1);

namespace app\controller\admin;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\common\Helper;
use app\model\Software as SoftwareModel;
use app\model\SoftwarePricing;
use think\facade\Db;
use think\facade\Log;

class Software extends BaseController
{
    /**
     * 软件列表
     * GET /admin/software/list
     * 参数: page, limit, name, software_id
     */
    public function list()
    {
        $page  = (int) $this->request->param('page', 1);
        $limit = (int) $this->request->param('limit', 20);
        $name  = $this->request->param('name', '');
        $sid   = $this->request->param('software_id', '');

        if ($limit > 100) {
            $limit = 100;
        }

        $query = SoftwareModel::where('is_deleted', 0);

        if (!empty($name)) {
            $query->whereLike('name', '%' . $name . '%');
        }

        if (!empty($sid)) {
            $query->where('software_id', $sid);
        }

        $query->order('id', 'desc');

        $total = $query->count();
        $list  = $query->page($page, $limit)->select();

        $list->each(function ($item) {
            $item->hidden(['api_secret']);
        });

        return Result::success([
            'total' => $total,
            'page'  => $page,
            'limit' => $limit,
            'list'  => $list,
        ]);
    }

    /**
     * 软件详情
     * GET /admin/software/:id
     */
    public function detail($id)
    {
        $software = SoftwareModel::where('id', $id)->where('is_deleted', 0)->find();
        if (!$software) {
            return Result::error(ErrorCode::NOT_FOUND, '软件不存在');
        }

        $software->hidden(['api_secret']);

        return Result::success($software);
    }

    /**
     * 创建软件
     * POST /admin/software/create
     * 参数: { name, description, machine_code_rule, max_machines }
     * api_secret 仅在创建时返回一次
     */
    public function create()
    {
        $name       = $this->request->param('name', '');
        $desc       = $this->request->param('description', '');
        $mcRule     = $this->request->param('machine_code_rule', 'default');
        $maxMachine = $this->request->param('max_machines', 3);

        if (empty($name)) {
            return Result::error(ErrorCode::PARAM_MISSING, '软件名称不能为空');
        }

        if (!is_numeric($maxMachine) || $maxMachine < 1 || $maxMachine > 100) {
            return Result::error(ErrorCode::PARAM_INVALID, '最大机器数范围1-100');
        }

        Db::startTrans();
        try {
            // 生成唯一software_id
            $softwareId = Helper::generateSoftwareId();
            while (SoftwareModel::where('software_id', $softwareId)->find()) {
                $softwareId = Helper::generateSoftwareId();
            }

            // 生成api_secret并加密存储
            $apiSecret         = Helper::generateApiSecret();
            $apiSecretEncrypted = Helper::aesEncrypt($apiSecret);

            $software = SoftwareModel::create([
                'software_id'          => $softwareId,
                'name'                 => $name,
                'description'          => $desc,
                'api_secret'           => $apiSecretEncrypted,
                'machine_code_rule'    => $mcRule,
                'max_machines'         => (int) $maxMachine,
                'is_enabled'           => 1,
                'is_deleted'           => 0,
            ]);

            Db::commit();

            // api_secret仅在创建时返回一次
            return Result::success([
                'software_id' => $softwareId,
                'api_secret'  => $apiSecret,
                'id'          => $software->id,
            ]);
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('软件创建失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SYSTEM_ERROR, '创建失败');
        }
    }

    /**
     * 更新软件信息
     * PUT /admin/software/update/:id
     * 参数: { name, description, machine_code_rule, max_machines, is_enabled }
     */
    public function update($id)
    {
        $software = SoftwareModel::where('id', $id)->where('is_deleted', 0)->find();
        if (!$software) {
            return Result::error(ErrorCode::NOT_FOUND, '软件不存在');
        }

        $data = [];

        $name = $this->request->param('name');
        if (!is_null($name)) {
            if (empty($name)) {
                return Result::error(ErrorCode::PARAM_INVALID, '软件名称不能为空');
            }
            $data['name'] = $name;
        }

        $desc = $this->request->param('description');
        if (!is_null($desc)) {
            $data['description'] = $desc;
        }

        $mcRule = $this->request->param('machine_code_rule');
        if (!is_null($mcRule)) {
            $data['machine_code_rule'] = $mcRule;
        }

        $maxMachine = $this->request->param('max_machines');
        if (!is_null($maxMachine)) {
            if (!is_numeric($maxMachine) || $maxMachine < 1 || $maxMachine > 100) {
                return Result::error(ErrorCode::PARAM_INVALID, '最大机器数范围1-100');
            }
            $data['max_machines'] = (int) $maxMachine;
        }

        $isEnabled = $this->request->param('is_enabled');
        if (!is_null($isEnabled)) {
            $data['is_enabled'] = (int) $isEnabled;
        }

        if (empty($data)) {
            return Result::error(ErrorCode::PARAM_MISSING, '没有需要更新的字段');
        }

        $software->save($data);

        return Result::success([], '更新成功');
    }

    /**
     * 删除软件（软删除）
     * DELETE /admin/software/delete/:id
     */
    public function delete($id)
    {
        $software = SoftwareModel::where('id', $id)->where('is_deleted', 0)->find();
        if (!$software) {
            return Result::error(ErrorCode::NOT_FOUND, '软件不存在');
        }

        $software->is_enabled = 0;
        $software->is_deleted = 1;
        $software->save();

        return Result::success([], '删除成功');
    }

    /**
     * 获取软件定价列表
     * GET /admin/software/pricing/:id
     */
    public function pricing($id)
    {
        $software = SoftwareModel::where('id', $id)->where('is_deleted', 0)->find();
        if (!$software) {
            return Result::error(ErrorCode::NOT_FOUND, '软件不存在');
        }

        $pricingList = SoftwarePricing::where('software_id', $software->software_id)
            ->order('sort_order', 'asc')
            ->order('id', 'asc')
            ->select();

        return Result::success($pricingList);
    }

    /**
     * 保存软件定价（全量覆盖+新增）
     * PUT /admin/software/savePricing/:id
     * 参数: { pricing: [{ duration_type, price, sort_order, is_enabled }] }
     */
    public function savePricing($id)
    {
        $software = SoftwareModel::where('id', $id)->where('is_deleted', 0)->find();
        if (!$software) {
            return Result::error(ErrorCode::NOT_FOUND, '软件不存在');
        }

        $pricing = $this->request->param('pricing', []);
        if (!is_array($pricing)) {
            return Result::error(ErrorCode::PARAM_INVALID, 'pricing参数格式错误');
        }

        $validDurationTypes = ['day', 'week', 'month', 'quarter', 'half_year', 'year', 'lifetime'];

        Db::startTrans();
        try {
            $existingIds = [];

            foreach ($pricing as $item) {
                $durationType = $item['duration_type'] ?? '';
                $price        = $item['price'] ?? null;
                $sortOrder    = $item['sort_order'] ?? 0;
                $isEnabled    = $item['is_enabled'] ?? 1;

                if (!in_array($durationType, $validDurationTypes)) {
                    Db::rollback();
                    return Result::error(ErrorCode::PARAM_INVALID, '无效的时长类型: ' . $durationType);
                }

                if (!is_numeric($price) || $price < 0) {
                    Db::rollback();
                    return Result::error(ErrorCode::PARAM_INVALID, '价格必须为非负数值');
                }

                $recordId = $item['id'] ?? 0;

                if ($recordId > 0) {
                    // 更新已有记录
                    $existing = SoftwarePricing::where('id', $recordId)
                        ->where('software_id', $software->software_id)
                        ->find();

                    if ($existing) {
                        $existing->duration_type = $durationType;
                        $existing->price         = $price;
                        $existing->sort_order    = (int) $sortOrder;
                        $existing->is_enabled    = (int) $isEnabled;
                        $existing->save();
                        $existingIds[] = $existing->id;
                    }
                } else {
                    // 新增记录
                    $newRecord = SoftwarePricing::create([
                        'software_id'   => $software->software_id,
                        'duration_type' => $durationType,
                        'price'         => $price,
                        'sort_order'    => (int) $sortOrder,
                        'is_enabled'    => (int) $isEnabled,
                    ]);
                    $existingIds[] = $newRecord->id;
                }
            }

            // 删除不在列表中的旧记录
            SoftwarePricing::where('software_id', $software->software_id)
                ->whereNotIn('id', $existingIds)
                ->delete();

            Db::commit();

            return Result::success([], '定价保存成功');
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('软件定价保存失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SYSTEM_ERROR, '保存失败');
        }
    }

    /**
     * 生成技术文档JSON
     * GET /admin/software/generateDoc/:id
     */
    public function generateDoc($id)
    {
        $software = SoftwareModel::where('id', $id)->where('is_deleted', 0)->find();
        if (!$software) {
            return Result::error(ErrorCode::NOT_FOUND, '软件不存在');
        }

        $pricingList = SoftwarePricing::where('software_id', $software->software_id)
            ->where('is_enabled', 1)
            ->order('sort_order', 'asc')
            ->select();

        $durationMap = [
            'day'        => '日',
            'week'       => '周',
            'month'      => '月',
            'quarter'    => '季',
            'half_year'  => '半年',
            'year'       => '年',
            'lifetime'   => '终身',
        ];

        $pricingDoc = [];
        foreach ($pricingList as $p) {
            $pricingDoc[] = [
                'duration_type' => $p->duration_type,
                'duration_name' => $durationMap[$p->duration_type] ?? $p->duration_type,
                'price'         => $p->price,
            ];
        }

        $doc = [
            'software' => [
                'software_id'       => $software->software_id,
                'name'              => $software->name,
                'description'       => $software->description,
                'max_machines'      => $software->max_machines,
                'machine_code_rule' => $software->machine_code_rule,
            ],
            'pricing'    => $pricingDoc,
            'api'        => [
                'base_url'              => $this->request->domain() . '/api',
                'activate_endpoint'     => '/software/activate',
                'verify_endpoint'       => '/software/verify',
                'deactivate_endpoint'   => '/software/deactivate',
                'heartbeat_endpoint'    => '/software/heartbeat',
                'coupon_activate'       => '/coupon/activate',
                'trial_activate'        => '/trial/activate',
            ],
            'auth_header' => [
                'key'   => 'X-Software-Id',
                'value' => $software->software_id,
            ],
            'generated_at' => date('Y-m-d H:i:s'),
        ];

        return Result::success($doc);
    }
}
