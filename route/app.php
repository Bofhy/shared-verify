<?php

// [路由定义] 所有API路由统一在此注册

use think\facade\Route;

// ==================== 公开接口（无需认证） ====================

// 软件列表
Route::get('api/software/list', 'api.Software/list');

// 软件定价方案
Route::get('api/software/:software_id/pricing', 'api.Software/pricing');

// 用户登录
Route::post('api/user/login', 'api.User/login');

// 优惠券查询
Route::get('api/coupon/check', 'api.Coupon/check');

// 试用码查询
Route::get('api/trial/check', 'api.Trial/check');

// 微信支付回调
Route::post('api/pay/wechat/callback', 'api.Pay/wechatCallback');

// 管理员登录（公开）
Route::post('api/admin/login', 'admin.Auth/login');


// ==================== 用户接口（需JWT认证） ====================

Route::group(function () {
    // 用户信息
    Route::get('api/user/info', 'api.User/info');

    // 删除机器码
    Route::delete('api/user/machines/:id', 'api.User/deleteMachine');

    // 创建订单
    Route::post('api/order/create', 'api.Order/create');

    // 查询订单
    Route::get('api/order/:order_no', 'api.Order/detail');

    // 使用优惠券
    Route::post('api/coupon/validate', 'api.Coupon/validateCoupon');

    // 释放优惠券（订单取消时）
    Route::post('api/coupon/release', 'api.Coupon/release');
})->middleware(\app\middleware\UserJwt::class);


// ==================== 软件API接口（需ApiSign签名验证） ====================

Route::group(function () {
    // 试用码激活
    Route::post('api/trial/activate', 'api.Trial/activate');

    // 软件激活
    Route::post('api/activation/activate', 'api.Activation/activate');

    // 软件验证（心跳检测）
    Route::post('api/activation/verify', 'api.Activation/verify');

    // 心跳续期
    Route::post('api/activation/heartbeat', 'api.Activation/heartbeat');
})->middleware(\app\middleware\ApiSign::class);


// ==================== 管理后台接口（需管理员JWT认证） ====================

Route::group(function () {

    // ---------- 软件管理 ----------
    Route::get('api/admin/software/list', 'admin.Software/list');
    Route::post('api/admin/software/create', 'admin.Software/create');
    Route::get('api/admin/software/:id', 'admin.Software/detail');
    Route::put('api/admin/software/:id', 'admin.Software/update');
    Route::delete('api/admin/software/:id', 'admin.Software/delete');

    // ---------- 软件版本管理（待实现） ----------
    // Route::get('api/admin/software/:id/versions', 'admin.SoftwareVersion/list');
    // Route::post('api/admin/software/:id/versions', 'admin.SoftwareVersion/create');
    // Route::put('api/admin/software/version/:version_id', 'admin.SoftwareVersion/update');
    // Route::delete('api/admin/software/version/:version_id', 'admin.SoftwareVersion/delete');

    // ---------- 定价方案管理 ----------
    Route::get('api/admin/software/:id/pricing', 'admin.Software/pricing');
    Route::put('api/admin/software/:id/pricing', 'admin.Software/savePricing');

    // ---------- 用户管理 ----------
    Route::get('api/admin/users', 'admin.User/list');
    Route::get('api/admin/users/:id', 'admin.User/detail');
    Route::put('api/admin/users/:id', 'admin.User/update');
    Route::delete('api/admin/users/:id', 'admin.User/delete');

    // ---------- 订单管理 ----------
    Route::get('api/admin/orders', 'admin.Order/list');
    Route::get('api/admin/orders/:id', 'admin.Order/detail');

    // ---------- 优惠券管理 ----------
    Route::get('api/admin/coupons', 'admin.Coupon/list');
    Route::post('api/admin/coupons', 'admin.Coupon/create');
    Route::post('api/admin/coupons/batch', 'admin.Coupon/batchCreate');
    Route::get('api/admin/coupons/:id', 'admin.Coupon/detail');
    Route::put('api/admin/coupons/:id', 'admin.Coupon/update');
    Route::delete('api/admin/coupons/:id', 'admin.Coupon/delete');

    // ---------- 试用码管理 ----------
    Route::get('api/admin/trials', 'admin.TrialCode/list');
    Route::post('api/admin/trials', 'admin.TrialCode/create');
    Route::post('api/admin/trials/batch', 'admin.TrialCode/batchCreate');
    Route::put('api/admin/trials/:id', 'admin.TrialCode/update');
    Route::delete('api/admin/trials/:id', 'admin.TrialCode/delete');

    // ---------- 激活记录管理（待实现） ----------
    // Route::get('api/admin/activations', 'admin.Activation/list');
    // Route::delete('api/admin/activations/:id', 'admin.Activation/delete');

    // ---------- 统计概览（待实现） ----------
    // Route::get('api/admin/dashboard', 'admin.Dashboard/index');

    // ---------- 系统设置 ----------
    Route::get('api/admin/settings', 'admin.Settings/get');
    Route::put('api/admin/settings', 'admin.Settings/update');

    // ---------- 管理员账户 ----------
    Route::post('api/admin/logout', 'admin.Auth/logout');
    Route::get('api/admin/auth/info', 'admin.Auth/info');
    Route::put('api/admin/auth/password', 'admin.Auth/changePassword');

})->middleware(\app\middleware\AdminJwt::class);


// 允许OPTIONS跨域预检请求
Route::options('api/<any>', function () {
    return '';
})->pattern(['any' => '.*']);
