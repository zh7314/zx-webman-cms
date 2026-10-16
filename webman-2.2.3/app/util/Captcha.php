<?php

namespace app\util;

use support\Redis;

/**
 * 后台图形验证码的存储与校验
 *
 * 约定：图片答案只保存在服务端（Redis），下发给前端的仅是一个随机 key。
 * 前端提交时回传 code + key，由 check() 比对并销毁，保证一次性使用。
 */
class Captcha
{
    //Redis key 前缀
    const KEY_PREFIX = 'admin_captcha:';

    //验证码有效期（秒）
    const TTL = RedisCode::FIVE_TTL;

    /**
     * 保存验证码答案，返回给前端使用的随机 key
     */
    public static function store(string $phrase): string
    {
        $key = md5(uniqid((string)mt_rand(), true));
        Redis::setEx(self::KEY_PREFIX . $key, self::TTL, strtolower($phrase));

        return $key;
    }

    /**
     * 校验验证码
     *
     * 无论成功与否都立即销毁，避免同一验证码被重复提交（防重放）。
     * 前端在收到失败响应后应重新获取验证码。
     */
    public static function check(string $key, string $code): bool
    {
        $redisKey = self::KEY_PREFIX . $key;
        $phrase = Redis::get($redisKey);
        Redis::del($redisKey);

        if (empty($phrase)) {
            return false;
        }

        return strtolower(trim($code)) === strtolower((string)$phrase);
    }
}
