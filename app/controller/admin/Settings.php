<?php

declare(strict_types=1);

namespace app\controller\admin;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\model\SystemSetting;
use think\facade\Db;
use think\facade\Log;

class Settings extends BaseController
{
    /**
     * 获取所有系统设置
     * GET /admin/settings/getAll
     */
    public function getAll()
    {
        $list = SystemSetting::where('is_deleted', 0)
            ->order('group', 'asc')
            ->order('sort_order', 'asc')
            ->select();

        // 按分组组织
        $grouped = [];
        foreach ($list as $item) {
            $group = $item->group ?: 'default';
            if (!isset($grouped[$group])) {
                $grouped[$group] = [];
            }

            // 根据类型转换值
            $value = $item->value;
            if ($item->type === 'number') {
                $value = (float) $value;
            } elseif ($item->type === 'boolean') {
                $value = in_array($value, ['1', 'true', 'on'], true);
            } elseif ($item->type === 'json') {
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $value = $decoded;
                }
            }

            $grouped[$group][] = [
                'key'        => $item->key,
                'value'      => $value,
                'label'      => $item->label,
                'type'       => $item->type,
                'options'    => $item->options,
                'description' => $item->description,
            ];
        }

        return Result::success($grouped);
    }

    /**
     * 批量更新系统设置
     * PUT /admin/settings/update
     * 参数: { settings: { key: value, ... } }
     */
    public function update()
    {
        $settings = $this->request->param('settings', []);

        if (!is_array($settings) || empty($settings)) {
            return Result::error(ErrorCode::PARAM_MISSING, 'settings参数不能为空');
        }

        Db::startTrans();
        try {
            $updatedCount = 0;

            foreach ($settings as $key => $value) {
                $setting = SystemSetting::where('key', $key)->where('is_deleted', 0)->find();

                if (!$setting) {
                    // 自动创建不存在的设置项
                    $setting = SystemSetting::create([
                        'key'        => $key,
                        'value'      => is_array($value) ? json_encode($value) : (string) $value,
                        'group'      => 'custom',
                        'type'       => 'string',
                        'label'      => $key,
                        'sort_order' => 0,
                        'is_enabled' => 1,
                        'is_deleted' => 0,
                    ]);
                    $updatedCount++;
                    continue;
                }

                // 值转换
                if ($setting->type === 'json' && is_array($value)) {
                    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                } elseif ($setting->type === 'boolean') {
                    $value = $value ? '1' : '0';
                } elseif ($setting->type === 'number') {
                    $value = (string) $value;
                } else {
                    $value = (string) $value;
                }

                $setting->value      = $value;
                $setting->updated_at = date('Y-m-d H:i:s');
                $setting->save();
                $updatedCount++;
            }

            Db::commit();

            return Result::success([
                'updated_count' => $updatedCount,
            ], '设置保存成功');
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('保存失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SYSTEM_ERROR, '保存失败');
        }
    }

    /**
     * 获取单个设置值
     * GET /admin/settings/get?key=xxx
     */
    public function get()
    {
        $key = $this->request->param('key', '');

        if (empty($key)) {
            return Result::error(ErrorCode::PARAM_MISSING, 'key参数不能为空');
        }

        $setting = SystemSetting::where('key', $key)->where('is_deleted', 0)->find();

        if (!$setting) {
            return Result::error(ErrorCode::NOT_FOUND, '设置项不存在');
        }

        $value = $setting->value;
        if ($setting->type === 'number') {
            $value = (float) $value;
        } elseif ($setting->type === 'boolean') {
            $value = in_array($value, ['1', 'true', 'on'], true);
        } elseif ($setting->type === 'json') {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $value = $decoded;
            }
        }

        return Result::success([
            'key'   => $setting->key,
            'value' => $value,
        ]);
    }
}
