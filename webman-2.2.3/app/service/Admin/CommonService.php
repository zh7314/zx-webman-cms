<?php

namespace app\service\Admin;


use app\model\Admin;
use app\model\AdminGroup;
use app\model\AdminPermission;
use app\model\BannerCate;
use app\model\DownloadCate;
use app\model\NewsCate;
use app\model\ProductCate;
use app\model\VideoCate;
use Exception;
use app\util\GlobalCode;
use ZX\Tools\File\SecurityCheck;
use ZX\Tools\File\MimeTypes;
use Webman\Http\UploadFile;

class CommonService
{
    //公共url：登录态即可访问的接口（不含具体业务模块）
    protected static $allowUrl = [
        '/api/admin/login',
        '/api/admin/logout',
        '/api/admin/getInfo',
        '/api/admin/getMenu',
        '/api/admin/getVersion',
        '/api/admin/changePwd',
        '/api/admin/getMenuTree',
        '/api/admin/getGroupTree',
        '/api/admin/getBannerCateTree',
        '/api/admin/getDownloadCateTree',
        '/api/admin/getNewsCateTree',
        '/api/admin/getProductCateTree',
        '/api/admin/getVideoCateTree',
        '/api/admin/uploadPic',
        '/api/admin/uploadFile',
        '/api/admin/monitor/overview',
    ];

    //业务接口模块 => 权限菜单 path
    protected static $apiPermissionMap = [
        '/api/admin/admin' => '/system/admin/index',
        '/api/admin/adminGroup' => '/system/group/index',
        '/api/admin/adminPermission' => '/system/permission/index',
        '/api/admin/adminLog' => '/system/log/index',
        '/api/admin/requestLog' => '/system/apiLog/index',
        '/api/admin/config' => '/system/config/index',
        '/api/admin/monitor' => '/system/monitor/index',
        '/api/admin/banner' => '/website/banner/index',
        '/api/admin/bannerCate' => '/website/bannerCate/index',
        '/api/admin/download' => '/website/download/index',
        '/api/admin/downloadCate' => '/website/downloadCate/index',
        '/api/admin/feedback' => '/website/feedback/index',
        '/api/admin/friendLink' => '/website/friendLink/index',
        '/api/admin/jobOffers' => '/website/jobOffers/index',
        '/api/admin/lang' => '/website/lang/index',
        '/api/admin/platform' => '/website/platform/index',
        '/api/admin/news' => '/website/news/index',
        '/api/admin/newsCate' => '/website/newsCate/index',
        '/api/admin/product' => '/website/product/index',
        '/api/admin/productCate' => '/website/productCate/index',
        '/api/admin/seo' => '/website/seo/index',
        '/api/admin/video' => '/website/video/index',
        '/api/admin/videoCate' => '/website/videoCate/index',
        '/api/admin/message' => '/website/message/index',
    ];

    //获取菜单数据
    public static function getMenu(int $adminId = 0, int $isAdmin = 10)
    {
        if (empty($adminId)) {
            throw new Exception('管理员ID为空');
        }
        $field = array('id', 'parent_id', 'name', 'path', 'icon', 'is_menu', 'component', 'hidden');
        $permission = AdminPermission::where('is_menu', 10)->orderBy('sort', 'asc')->orderBy('id', 'asc')->get($field)->toArray();

        if (empty($permission)) {
            return [];
        }
        //获取菜单树数组
        $menu = self::treeMenu($permission);
        //店铺管理员或者超级管理员都有全部权限
        if ($isAdmin == 10) {
            return $menu;
        } else {
            return self::filterMenu($menu, $adminId);
        }
    }

    //过滤菜单，只做到3层过滤，超过4层不支持，第三层作为具体菜单层
    public static function filterMenu(array $menu = [], int $adminId = 0)
    {
        //这里要用菜单自身ID（father=false），否则拿到的是父级ID，无法与子菜单匹配
        $permission = self::getCurrentAdminPermission($adminId, false);
        if (empty($permission)) {
            //如果在 admin_group  admin_permission  admin 三表关系有问题查询会有问题，就会返回false，就直接返回空，没有菜单
            return null;
        }

        $filter = function (array $nodes) use (&$filter, $permission): array {
            $result = [];
            foreach ($nodes as $node) {
                if (!empty($node['children'])) {
                    $children = $filter($node['children']);
                    if (empty($children)) {
                        continue;
                    }
                    $node['children'] = $children;
                    $result[] = $node;
                } elseif (in_array($node['id'], $permission)) {
                    unset($node['children']);
                    $result[] = $node;
                }
            }
            return $result;
        };

        return $filter($menu);
    }

    //获取当前用户的权限ID集合数组
    public static function getCurrentAdminPermission(int $adminId = 0, bool $father = true)
    {
        $admin = Admin::where('id', $adminId)->first(['admin_group_ids']);
        if ($admin == null) {
            return null;
        }
        if (empty($admin->admin_group_ids)) {
            return null;
        }

        $adminGroup = AdminGroup::whereIn('id', $admin->admin_group_ids)->get(['permission_ids'])->toArray();
        if (empty($adminGroup)) {
            throw new Exception('系统权限组设置有问题');
        }
        //合并 permission_ids 在做查询，减少查询，提高性能
        $permission_ids = [];
        foreach ($adminGroup as $k => &$v) {
            //空，unset防止出错
            if (empty($v['permission_ids'])) {
                unset($v);
            } else {
                foreach ($v['permission_ids'] as $kk => $vv) {
                    $permission_ids[] = $vv;
                }
            }
        }

        $ids_unique = array_unique($permission_ids);
        //防止数据出错
        $adminPermission = AdminPermission::whereIn('id', $ids_unique)->get(['id', 'parent_id'])->toArray();
        if (empty($adminPermission)) {
            throw new Exception('未获得权限数据');
        }

        $return_array = array();
        foreach ($adminPermission as $key => $value) {
            if ($father) {
                $return_array[] = $value['parent_id'];
            } else {
                $return_array[] = $value['id'];
            }
        }

        return array_unique($return_array);
    }

    //递归数据
    public static function treeMenu(?array $menu = null, int $parent = 0, string $parentKey = 'parent_id')
    {
        $tree = array();
        foreach ($menu as $v) {
            if ($v[$parentKey] == $parent) {
                $v['children'] = self::treeMenu($menu, $v['id'], $parentKey);
                if (empty($v['children'])) {
                    unset($v['children']);
                }
                $tree[] = $v;
            }
        }
        return $tree;
    }

    //生成下拉菜单树数据
    public static function pullTree(array $arr = [], $parent = 0, string $parentKey = 'parent_id', int $level = 0, string $nameKey = 'name')
    {
        static $pullTree = [];
        foreach ($arr as $v) {
            if ($v[$parentKey] == $parent) {
                // 找到子节点
                $v['label'] = str_repeat("++++", $level) . $v[$nameKey];
                $pullTree[] = $v;
                //继续寻找当前下级
                self::pullTree($arr, $v['id'], $parentKey, $level + 1, $nameKey);
            }
        }
        return $pullTree;
    }

    /*
     * 注意超级管理员最好只有一个，可以通过更改store_id 登录所有的店铺后台，这个权限最好不要随便给，因为删除的权限给的都是ID=1的账号
     */

    public static function permissionCheck(int $adminId = 0, string $requestUrl = '')
    {
        $admin = Admin::where('id', $adminId)->first();
        if ($admin == null) {
            throw new Exception('管理员信息丢失，联系管理员');
        }
        if ($admin->is_admin !== 10) {
            if (!in_array($requestUrl, self::$allowUrl)) {
                //不在$allow_url，再查询在授权数据里面是否有
                $permission_ids_array = self::getCurrentAdminPermission($adminId, false);
                if (empty($permission_ids_array)) {
                    throw new Exception('没有权限1');
                } else {
                    $permissions = self::getPermissionUrl($permission_ids_array);

                    if (empty($permissions)) {
                        throw new Exception('没有权限2');
                    } else {
                        $resultArray = [];
                        foreach ($permissions as $k => $v) {
                            if (!empty($v['path'])) {
                                $resultArray[] = $v['path'];
                            }
                        }
                        $resultArray = array_unique($resultArray);
//                        p($requestUrl);
//                        pp($resultArray);
                        if (!in_array($requestUrl, $resultArray)) {
                            //接口地址未被单独授权时，按所属业务模块匹配菜单权限
                            $menuPath = self::matchApiPermission($requestUrl);
                            if ($menuPath === null || !in_array($menuPath, $resultArray)) {
                                throw new Exception('没有权限3');
                            }
                        }
                    }
                }
            }
        }

    }

    //根据请求接口地址匹配对应的权限菜单 path
    public static function matchApiPermission(string $requestUrl = ''): ?string
    {
        $matched = null;
        $matchedLength = 0;
        foreach (self::$apiPermissionMap as $prefix => $menuPath) {
            if (($requestUrl === $prefix || str_starts_with($requestUrl, $prefix . '/')) && strlen($prefix) > $matchedLength) {
                $matched = $menuPath;
                $matchedLength = strlen($prefix);
            }
        }
        return $matched;
    }

    //根据权限ids获取权限url数组
    public static function getPermissionUrl(array $idsArray = [])
    {
        return AdminPermission::whereIn('id', $idsArray)->get()->toArray();
    }

    //兼容：为菜单节点补全 SCUI 前端所需的 meta（递归处理，支持任意层级）
    public static function orderedArray(array $array = [])
    {
        foreach ($array as &$v) {
            $v = self::buildMenuMeta($v);
        }
        unset($v); //断开引用，避免后续循环误改最后一个元素
        return array_values($array);
    }

    /*
     * 为单个菜单节点补 meta 并递归处理 children
     *
     * SCUI 前端消费的 meta 字段：
     *   title  菜单标题（NavMenu / 面包屑 / 标签页）
     *   icon   图标
     *   hidden 是否隐藏（NavMenu、search 过滤）
     *   type   menu | link | iframe | button（NavMenu 判断外链、search 过滤按钮）
     *   tag    菜单右上角标签，如 NEW
     *   fullpage / affix  整页路由、固定标签页（如需可从表字段扩展）
     */
    protected static function buildMenuMeta(array $node = []): array
    {
        //递归子节点；保持原行为：空 children 直接去掉，避免前端把 [] 当成"有子集"
        if (!empty($node['children'])) {
            $children = [];
            foreach (array_values($node['children']) as $child) {
                $children[] = self::buildMenuMeta($child);
            }
            $node['children'] = $children;
        } else {
            unset($node['children']);
        }

        $meta = (isset($node['meta']) && is_array($node['meta'])) ? $node['meta'] : [];
        $meta['title'] = $meta['title'] ?? ($node['name'] ?? '');
        $meta['icon'] = $meta['icon'] ?? ($node['icon'] ?? '');
        //hidden = 10 表示显示，其余为隐藏
        $meta['hidden'] = (int)($node['hidden'] ?? 10) !== 10;
        $meta['type'] = $meta['type'] ?? self::menuType($node);
        if (isset($node['tag']) && !isset($meta['tag'])) {
            $meta['tag'] = $node['tag'];
        }
        $node['meta'] = $meta;

        return $node;
    }

    //推断菜单类型：http(s) 开头视为外链，其余按 is_menu 区分菜单/按钮
    protected static function menuType(array $node = []): string
    {
        $path = (string)($node['path'] ?? '');
        if (preg_match('#^https?://#i', $path)) {
            return 'link';
        }
        return (int)($node['is_menu'] ?? 10) === 10 ? 'menu' : 'button';
    }

    //全局通用文件上传组件
    public static function uploadFile(UploadFile $uploadedFile, array $acceptExt, string $fileType = 'image')
    {
        $ext = $uploadedFile->getUploadExtension();
        if (!in_array($ext, $acceptExt)) {
            throw new Exception('文件名后缀不允许');
        }
        //图片检测安全
        if ($fileType == 'image') {
            $res = self::checkMimeType($uploadedFile, $ext);
            if ($res == false) {
                throw new Exception('文件安全检测未通过');
            }
        }

        $date = date('Ymd');
        $filePath = GlobalCode::UPLOAD_URL . DIRECTORY_SEPARATOR . $fileType . DIRECTORY_SEPARATOR . $date . DIRECTORY_SEPARATOR;
        $allDir = public_path() . DIRECTORY_SEPARATOR . $filePath;

        if (!is_dir($allDir)) {
            if (!mkdir($allDir, 0755, true)) {
                throw new Exception('创建文件夹失败');
            }
        }

        $fileName = getToken() . '.' . $ext;
        $uploadedFile->move($allDir . DIRECTORY_SEPARATOR . $fileName);
        /*
         * 注意windows下返回的地址可能会出现双斜杠，linux不会
         * windows：http://www.la.com/upload\\image\\20230626\\15d092d9058b7c3ac1952c79ede5b411.jpg
         * linux：http://www.la.com/upload/image/20230626/15d092d9058b7c3ac1952c79ede5b411.jpg
         */
        $path = $filePath . $fileName;

        return ['id' => uniqid(), 'src' => getResource($path), 'fileName' => $fileName, 'path' => $path];
    }

    //检测文件是否合法
    public static function checkMimeType(UploadFile $uploadedFile, string $ext = '')
    {
        try {
            $filePath = $uploadedFile->getPathname();
            $fileMimeType = mime_content_type($filePath);
            $mimeTypes = MimeTypes::getImage();
            $isExist = array_key_exists($fileMimeType, $mimeTypes);

            if (!$isExist) {
                throw new Exception('非允许mime types类型');
            }

            list($width, $height, $type, $attr) = getimagesize($filePath, $ext);
            if ($width <= 0 || $height <= 0) {
                return false;
            } else {
                return true;
            }

        } catch (Exception $e) {
            return false;
        }

    }

    //格式化菜单，兼容 scui
    public static function formatMenu(array $array = [])
    {
//        pp($array);

        $menu = [];
        foreach ($array as $k => &$v) {
//            $menu[$k][''] = $v[''];

            if (!empty($v['children'])) {
                foreach ($v['children'] as $kk => &$vv) {
                    if (!empty($vv['children'])) {
                        foreach ($vv['children'] as $kkk => &$vvv) {


//                            $menu['']
                        }
                        $vv['children'] = array_values($vv['children']);
                    }
                }
                $v['children'] = array_values($v['children']);
            }
        }
        $newArray = array_values($array);


        return $newArray;
    }

    public static function getGroupTree(array $array = [])
    {
        $group = AdminGroup::orderBy('sort', 'asc')->orderBy('id', 'asc')->get()->toArray();

        if (empty($group)) {
            return [];
        }

        return self::treeMenu($group);
    }

    public static function getMenuTree(array $array = [])
    {
        $permission = AdminPermission::orderBy('sort', 'asc')->orderBy('id', 'asc')->get()->toArray();

        if (empty($permission)) {
            return [];
        }
        //获取菜单树数组
        return self::treeMenu($permission);
    }

    public static function getdownloadCateTree(array $array = [])
    {
        $cate = DownloadCate::orderBy('sort', 'asc')->orderBy('id', 'asc')->get()->toArray();

        if (empty($cate)) {
            return [];
        }
        //获取菜单树数组
        return self::treeMenu($cate);
    }

    public static function getNewsCateTree(array $array = [])
    {
        $cate = NewsCate::orderBy('sort', 'asc')->orderBy('id', 'asc')->get()->toArray();

        if (empty($cate)) {
            return [];
        }
        //获取菜单树数组
        return self::treeMenu($cate);
    }

    public static function getProductCateTree(array $array = [])
    {
        $cate = ProductCate::orderBy('sort', 'asc')->orderBy('id', 'asc')->get()->toArray();

        if (empty($cate)) {
            return [];
        }
        //获取菜单树数组
        return self::treeMenu($cate);
    }

    public static function getVideoCateTree(array $array = [])
    {
        $cate = VideoCate::orderBy('sort', 'asc')->orderBy('id', 'asc')->get()->toArray();

        if (empty($cate)) {
            return [];
        }
        //获取菜单树数组
        return self::treeMenu($cate);
    }

    public static function getBannerCateTree(array $array = [])
    {
        $cate = BannerCate::orderBy('sort', 'asc')->orderBy('id', 'asc')->get()->toArray();

        if (empty($cate)) {
            return [];
        }
        //获取菜单树数组
        return self::treeMenu($cate);
    }
}

