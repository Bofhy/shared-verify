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
     * GET /api/admin/settings
     */
    public function get()
    {
        $list = SystemSetting::order('id', 'asc')->select();

        $settings = [];
        foreach ($list as $item) {
            $settings[$item->setting_key] = [
                'value'       => $item->setting_value,
                'description' => $item->description,
            ];
        }

        return Result::success($settings);
    }

    /**
     * 批量更新系统设置
     * PUT /api/admin/settings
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
                $setting = SystemSetting::where('setting_key', $key)->find();

                if (!$setting) {
                    // 自动创建不存在的设置项
                    SystemSetting::create([
                        'setting_key'   => $key,
                        'setting_value' => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value,
                        'description'   => '',
                    ]);
                    $updatedCount++;
                    continue;
                }

                $setting->setting_value = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
                $setting->save();
                $updatedCount++;
            }

            Db::commit();

            return Result::success([
                'updated_count' => $updatedCount,
            ], '设置保存成功');
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('保存设置失败', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return Result::error(ErrorCode::SYSTEM_ERROR, '保存失败');
        }
    }
}
