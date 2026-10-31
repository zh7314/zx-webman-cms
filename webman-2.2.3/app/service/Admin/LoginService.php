<?php

namespace app\service\Admin;

use app\model\Admin;
use app\util\Captcha;
use app\util\GlobalCode;
use Exception;

class LoginService
{

    //密码两次md5加密
    public static function login(string $name = '', string $password = '', string $code = '', string $captchaKey = '')
    {
        //先校验图形验证码：答案保存在服务端 Redis，此处比对后立即销毁
        if (empty($code)) {
            throw new Exception('验证码不能为空');
        }
        if (empty($captchaKey)) {
            throw new Exception('验证码已失效，请刷新验证码后重试');
        }
        if (!Captcha::check($captchaKey, $code)) {
            throw new Exception('验证码错误');
        }

        if (empty($name)) {
            throw new Exception('登录名不能为空');
        }
        if (empty($password)) {
            throw new Exception('密码不能为空');
        }

        $admin = Admin::where('name', $name)->first();
        if (empty($admin)) {
            throw new Exception('登录名不存在');
        }
        if (md5(md5($password . $admin->salt)) !== (string)$admin->password) {
            throw new Exception('密码错误');
        }
        if ((int)$admin->status !== 10) {
            throw new Exception('账号已停用，请联系管理员');
        }

        $token = getToken($admin->id);

        $admin->token_time = date('Y-m-d H:i:s', time());
        $admin->token = $token;
        $res = $admin->save();
        if (empty($res)) {
            throw new Exception('更新token失败');
        }
        $data = [];

        $data['token'] = $token;
        $data['userInfo']['dashboard'] = '';
        $data['userInfo']['role'][] = ["SA", "admin", "Auditor"];
        $data['userInfo']['userId'] = $admin->id;
        $data['userInfo']['avatar'] = getResource($admin->avatar);
        $data['userInfo']['userName'] = $admin->real_name;
        $data['tokenTime'] = GlobalCode::TOKEN_TIME;
        $data['tokenKey'] = GlobalCode::API_TOKEN;

        return $data;
    }

    public static function logout(int $adminId = 0)
    {
        //清除token
        $admin = Admin::where('id', $adminId)->first();
        if ($admin == null) {
            return null;
        }
        $admin->token = '';
        $res = $admin->save();
        if ($res == false) {
            throw new Exception('退出失败，请联系管理员');
        }
        return $res;
    }

    public static function getInfo(int $adminId = 0)
    {
        if (empty($adminId)) {
            throw new Exception('id参数缺失');
        }
        $admin = Admin::where('id', $adminId)->first();
        if ($admin == null) {
            throw new Exception('用户不存在');
        }

        $data = [];
        $data['name'] = $admin->real_name;
        $data['avatar'] = getResource($admin->avatar);
        $data['introduction'] = 'admin';
        $data['roles'][] = 'admin';

        return $data;
    }

    public static function getMenu(int $adminId = 0)
    {
        if (empty($adminId)) {
            throw new Exception('id参数缺失');
        }
        $admin = Admin::where('id', $adminId)->first();
        if ($admin == null) {
            throw new Exception('用户不存在');
        }

        $data = [];
        $data['dashboardGrid'] = ["welcome", "ver", "time", "progress", "echarts", "about"];
        $data['permissions'] = ["list.add", "list.edit", "list.delete", "user.add", "user.edit", "user.delete"];

        $data['menu'] = CommonService::getMenu($admin->id, $admin->is_admin);
        $data['menu'] = CommonService::orderedArray($data['menu']);

//        $t = [];
//        $t['0']['name'] = '首页';
//        $t['0']['path'] = '/home';
//        $t['0']['meta']['title'] = '首页';
//        $t['0']['meta']['icon'] = 'el-icon-eleme-filled';
//        $t['0']['meta']['type'] = 'menu';
//        $t['0']['children']['0']['name'] = '控制台';
//        $t['0']['children']['0']['path'] = '/home/index';
//        $t['0']['children']['0']['meta']['title'] = '控制台';
//        $t['0']['children']['0']['meta']['icon'] = 'el-icon-menu';
//        $t['0']['children']['0']['meta']['affix'] = 'true';
//        $t['0']['children']['0']['component'] = '/home/index';
//        $t['0']['children']['1']['name'] = '帐号信息';
//        $t['0']['children']['1']['path'] = '/usercenter/index';
//        $t['0']['children']['1']['meta']['title'] = '帐号信息';
//        $t['0']['children']['1']['meta']['icon'] = 'el-icon-user';
//        $t['0']['children']['1']['meta']['tag'] = 'bug';
//        $t['0']['children']['1']['meta']['fullpage'] = 'true';
//        $t['0']['children']['1']['meta']['hiddenBreadcrumb'] = 'true';
//        $t['0']['children']['1']['component'] = '/userCenter/index';
//        $data['menu'] = $t;

        return $data;
    }

    public static function getVersion()
    {
        return '1.6.9';
    }

    public static function changePwd(array $where = [])
    {
        if (empty($where['id'])) {
            throw new Exception('用户id不能为空');
        }
        if (empty($where['userPassword'])) {
            throw new Exception('用户密码不能为空');
        }
        if (empty($where['newPassword'])) {
            throw new Exception('用户新密码不能为空');
        }
        if (empty($where['confirmNewPassword'])) {
            throw new Exception('用户新确认密码不能为空');
        }
        $admin = Admin::where('id', $where['id'])->first();
        if ($admin == null) {
            throw new Exception('该用户不存在');
        }

        if (md5(md5($where['userPassword'] . $admin->salt)) !== (string)$admin->password) {
            throw new Exception('用户密码错误');
        }
        if ($where['newPassword'] != $where['confirmNewPassword']) {
            throw new Exception('新密码不一样');
        }
        $admin->password = md5(md5($where['newPassword'] . $admin->salt));
        $res = $admin->save();
        if ($res == false) {
            throw new Exception('修改密码失败');
        }
        return $res;
    }
}
