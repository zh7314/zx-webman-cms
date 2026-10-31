<?php

namespace app\controller\Admin;

use Webman\Captcha\CaptchaBuilder;
use Webman\Captcha\PhraseBuilder;
use support\annotation\Middleware;
use support\annotation\route\RouteGroup;
use support\annotation\route\Get;
use support\annotation\route\Post;
use app\middleware\AdminCheck;
use app\middleware\AdminLog;
use app\middleware\CrossDomain;
use app\service\Admin\CommonService;
use app\service\Admin\LoginService;
use support\Db;
use Throwable;
use Exception;
use app\util\Captcha;
use app\util\ResponseTrait;
use support\Request;

#[RouteGroup('/api/admin')]
class IndexController
{
    use ResponseTrait;

    #[Get('/getCaptcha')]
    #[Middleware(CrossDomain::class, AdminLog::class)]
    public function getCaptcha(Request $request)
    {
        try {
            // 4 位字符，画布 160x56；字号随 width/字符数自动放大，再收紧倾斜与纵向抖动，
            // 避免字符被拉散（规格与 zx-laravel-cms 的 config/captcha.php default 一致）
            $builder = new CaptchaBuilder(null, new PhraseBuilder(4));
            $builder->setMaxAngle(6);
            $builder->setMaxOffset(2);
            $builder->setMaxBehindLines(1);
            $builder->setMaxFrontLines(1);
            $builder->build(160, 56);

            //答案存服务端，仅把随机 key 下发，避免把 getPhrase() 暴露给浏览器
            $key = Captcha::store($builder->getPhrase());

            $data = ['img' => $builder->inline(), 'key' => $key];

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/login')]
    #[Middleware(CrossDomain::class, AdminLog::class)]
    public function login(Request $request)
    {
        try {

            $name = parameterCheck($request->input('username'), 'string', '');
            $password = parameterCheck($request->input('password'), 'string', '');

            $code = parameterCheck($request->input('code'), 'string', '');
            $captchaKey = parameterCheck($request->input('captchaKey'), 'string', '');

            $data = LoginService::login($name, $password, $code, $captchaKey);

            return $this->success($data, '登录成功');
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/logout')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
    public function logout(Request $request)
    {
        try {

            $adminId = parameterCheck($request->admin_id, 'int', 0);

            $data = LoginService::logout($adminId);

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/getInfo')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
    public function getInfo(Request $request)
    {
        try {

            $adminId = parameterCheck($request->admin_id, 'int', 0);

            $data = LoginService::getInfo($adminId);

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/getMenu', '获取菜单信息')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
    public function getMenu(Request $request)
    {
        try {
            $adminId = parameterCheck($request->admin_id, 'int', 0);

            $data = LoginService::getMenu($adminId);

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }


    #[Post('/uploadPic')]
    #[Middleware(CrossDomain::class, AdminLog::class)]
    public function uploadPic(Request $request)
    {
        $file = $request->file('file');

        try {
            if ($file == null) {
                throw new Exception('未找到上传文件');
            }
            $data = CommonService::uploadFile($file, ['jpg', 'jpeg', 'png', 'mbp', 'gif']);

            return $this->success($data, '上传成功');
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/uploadFile')]
    #[Middleware(CrossDomain::class, AdminLog::class)]
    public function uploadFile(Request $request)
    {
        $file = $request->file('file');

        try {
            if ($file == null) {
                throw new Exception('未找到上传文件');
            }
            $data = CommonService::uploadFile($file, ['xls', 'xlsx', 'pdf', 'xls', 'xlsx', 'doc', 'docx', 'ppt', 'zip', 'pptx', 'mp4', 'flv'], 'file');

            return $this->success($data, '上传成功');
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/getVersion')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
    public function getVersion(Request $request)
    {
        try {

            $data = LoginService::getVersion();

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/changePwd')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
    public function changePwd(Request $request)
    {

        Db::beginTransaction();
        try {
            $where = [];
            $where['id'] = parameterCheck($request->admin_id, 'int', 0);

            $where['userPassword'] = parameterCheck($request->input('userPassword'), 'string', '');
            $where['newPassword'] = parameterCheck($request->input('newPassword'), 'string', '');
            $where['confirmNewPassword'] = parameterCheck($request->input('confirmNewPassword'), 'string', '');

            $data = LoginService::changePwd($where);

            Db::commit();
            return $this->success($data);
        } catch (Throwable $e) {
            Db::rollBack();
            return $this->fail($e);
        }
    }

    #[Post('/getGroupTree')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
    public function getGroupTree(Request $request)
    {
        try {

            $data = CommonService::getGroupTree();

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/getMenuTree')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
    public function getMenuTree(Request $request)
    {
        try {

            $data = CommonService::getMenuTree();

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/getDownloadCateTree')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
    public function getdownloadCateTree(Request $request)
    {
        try {

            $data = CommonService::getdownloadCateTree();

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/getNewsCateTree')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
    public function getNewsCateTree(Request $request)
    {
        try {

            $data = CommonService::getNewsCateTree();

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/getProductCateTree')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
    public function getProductCateTree(Request $request)
    {
        try {

            $data = CommonService::getProductCateTree();

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/getVideoCateTree')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
    public function getVideoCateTree(Request $request)
    {
        try {

            $data = CommonService::getVideoCateTree();

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/getBannerCateTree')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
    public function getBannerCateTree(Request $request)
    {
        try {

            $data = CommonService::getBannerCateTree();

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }
}
