<?php
declare(strict_types=1);
namespace app\controller\api;

use app\common\BaseController;
use app\common\Result;
use app\common\ErrorCode;
use app\model\Order as OrderModel;
use app\service\WechatPayService;
use app\service\CouponService;
use app\service\ActivationService;
use think\facade\Db;
use think\facade\Log;

class Pay extends BaseController
{
    /**
     * 微信支付回调通知
     * POST /api/pay/wechatCallback
     */
    public function wechatCallback()
    {
        $rawBody   = file_get_contents('php://input');
        $signature = $this->request->header('Wechat-Signature', '');

        if (empty($rawBody)) {
            return json(['code' => 'FAIL', 'message' => '请求体为空']);
        }

        try {
            $data = WechatPayService::verifyCallback($rawBody, $signature);
        } catch (\Exception $e) {
            Log::error('验签失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return json(['code' => 'FAIL', 'message' => '验签失败']);
        }

        $resource = $data['resource'] ?? [];
        $tradeState = $resource['trade_state'] ?? '';

        if ($tradeState !== 'SUCCESS') {
            return json(['code' => 'SUCCESS', 'message' => '处理完成（非成功状态）']);
        }

        $outTradeNo     = $resource['out_trade_no'] ?? '';
        $transactionId  = $resource['transaction_id'] ?? '';

        if (empty($outTradeNo)) {
            return json(['code' => 'FAIL', 'message' => '缺少商户订单号']);
        }

        $order = OrderModel::where('order_no', $outTradeNo)->find();
        if (empty($order)) {
            return json(['code' => 'FAIL', 'message' => '订单不存在']);
        }

        if ($order->pay_status == 1) {
            return json(['code' => 'SUCCESS', 'message' => '已处理']);
        }

        Db::startTrans();
        try {
            $order->pay_status     = 1;
            $order->pay_time       = date('Y-m-d H:i:s');
            $order->transaction_id = $transactionId;
            $order->callback_raw   = $rawBody;
            $order->updated_at     = date('Y-m-d H:i:s');
            $order->save();

            if (!empty($order->coupon_id)) {
                CouponService::confirmUsage($order->coupon_id, $order->id);
            }

            ActivationService::activateForOrder($order);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('业务处理失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return json(['code' => 'FAIL', 'message' => '业务处理失败']);
        }

        return json(['code' => 'SUCCESS', 'message' => '成功']);
    }
}
