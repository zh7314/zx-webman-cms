#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""把旧 webman 1.5 CMS 业务逻辑迁移到 webman 2.2.3，并按 2.2 最新写法（注解路由）改造控制器。"""
import os
import re
import shutil
import sys

OLD = r"C:/Users/90346/Desktop/1/zx-webman-cms/webman"
NEW = r"C:/Users/90346/Desktop/1/zx-webman-cms/webman-2.2.3"

written = []


def read(p):
    with open(p, encoding="utf-8") as f:
        return f.read()


def write(rel, content):
    p = os.path.join(NEW, rel)
    os.makedirs(os.path.dirname(p), exist_ok=True)
    with open(p, "w", encoding="utf-8", newline="\n") as f:
        f.write(content)
    written.append(rel)


def transform_common(text):
    # webman 2.x：命名空间大小写规范化
    text = text.replace("webman\\Http\\UploadFile", "Webman\\Http\\UploadFile")
    text = text.replace("use Webman\\Http\\UploadFile;", "use Webman\\Http\\UploadFile;")
    return text


def copy_tree(src_rel, dst_rel, transform=None, skip=()):
    src_root = os.path.join(OLD, src_rel)
    for root, _dirs, files in os.walk(src_root):
        for name in files:
            if name in skip:
                continue
            sp = os.path.join(root, name)
            rel = os.path.relpath(sp, src_root).replace("\\", "/")
            content = read(sp)
            if transform:
                content = transform(content)
            write(dst_rel + "/" + rel, content)


# ---------------------------------------------------------------- 1. util / middleware / model / service
copy_tree("app/util", "app/util")

copy_tree("app/middleware", "app/middleware")

copy_tree(
    "app/model",
    "app/model",
    transform=lambda t: transform_common(t).replace(
        "use Illuminate\\Database\\Eloquent\\Model;", "use support\\Model;"
    ),
    skip=("Test.php",),
)

copy_tree("app/service", "app/service", transform=transform_common, skip=(".gitignore",))

# ---------------------------------------------------------------- 2. 控制器：注入注解路由
CRUD = [
    ("Admin/AdminController.php", "admin"),
    ("Admin/AdminGroupController.php", "adminGroup"),
    ("Admin/AdminLogController.php", "adminLog"),
    ("Admin/AdminPermissionController.php", "adminPermission"),
    ("Admin/BannerCateController.php", "bannerCate"),
    ("Admin/BannerController.php", "banner"),
    ("Admin/ConfigController.php", "config"),
    ("Admin/DownloadCateController.php", "downloadCate"),
    ("Admin/DownloadController.php", "download"),
    ("Admin/FeedbackController.php", "feedback"),
    ("Admin/FileController.php", "file"),
    ("Admin/FriendLinkController.php", "friendLink"),
    ("Admin/JobOffersController.php", "jobOffers"),
    ("Admin/LangController.php", "lang"),
    ("Admin/MessageController.php", "message"),
    ("Admin/NewsCateController.php", "newsCate"),
    ("Admin/NewsController.php", "news"),
    ("Admin/PlatformController.php", "platform"),
    ("Admin/ProductCateController.php", "productCate"),
    ("Admin/ProductController.php", "product"),
    ("Admin/RequestLogController.php", "requestLog"),
    ("Admin/SeoController.php", "seo"),
    ("Admin/VideoCateController.php", "videoCate"),
    ("Admin/VideoController.php", "video"),
]

CRUD_METHODS = ["getList", "getAll", "getOne", "add", "save", "delete"]

ADMIN_AUTH_MW = "#[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]"
ADMIN_OPEN_MW = "#[Middleware(CrossDomain::class, AdminLog::class)]"

ADMIN_INDEX_METHODS = [
    # (方法名, HTTP 方法, 路由路径, 中间件, 路由名)
    ("getCaptcha", "Get", "/getCaptcha", ADMIN_OPEN_MW, None),
    ("login", "Post", "/login", ADMIN_OPEN_MW, None),
    ("logout", "Post", "/logout", ADMIN_AUTH_MW, None),
    ("getInfo", "Post", "/getInfo", ADMIN_AUTH_MW, None),
    ("getMenu", "Post", "/getMenu", ADMIN_AUTH_MW, "获取菜单信息"),
    ("uploadPic", "Post", "/uploadPic", ADMIN_OPEN_MW, None),
    ("uploadFile", "Post", "/uploadFile", ADMIN_OPEN_MW, None),
    ("getVersion", "Post", "/getVersion", ADMIN_AUTH_MW, None),
    ("changePwd", "Post", "/changePwd", ADMIN_AUTH_MW, None),
    ("getGroupTree", "Post", "/getGroupTree", ADMIN_AUTH_MW, None),
    ("getMenuTree", "Post", "/getMenuTree", ADMIN_AUTH_MW, None),
    ("getdownloadCateTree", "Post", "/getDownloadCateTree", ADMIN_AUTH_MW, None),
    ("getNewsCateTree", "Post", "/getNewsCateTree", ADMIN_AUTH_MW, None),
    ("getProductCateTree", "Post", "/getProductCateTree", ADMIN_AUTH_MW, None),
    ("getVideoCateTree", "Post", "/getVideoCateTree", ADMIN_AUTH_MW, None),
    ("getBannerCateTree", "Post", "/getBannerCateTree", ADMIN_AUTH_MW, None),
]


def inject_use_statements(text, needed):
    """在 namespace 行后插入 use 语句。"""
    m = re.search(r"^namespace\s+[^;]+;\n", text, re.M)
    if not m:
        raise RuntimeError("namespace not found")
    head = text[: m.end()]
    body = text[m.end():]
    uses = "".join(f"use {u};\n" for u in needed)
    return head + "\n" + uses + body.lstrip("\n")


def annotate_method(text, method, attr_line):
    """在指定方法定义前插入注解行（保持缩进）。"""
    pattern = re.compile(
        r"^([ \t]*)(?=(?:public|protected|private)\s+(?:static\s+)?function\s+"
        + re.escape(method)
        + r"\s*\()",
        re.M,
    )
    if not pattern.search(text):
        raise RuntimeError(f"method {method} not found")
    return pattern.sub(lambda m: m.group(1) + attr_line + "\n" + m.group(1), text, count=1)


def build_crud_controller(rel, prefix):
    text = transform_common(read(os.path.join(OLD, "app/controller", rel)))
    text = inject_use_statements(
        text,
        [
            "support\\annotation\\Middleware",
            "support\\annotation\\route\\RouteGroup",
            "support\\annotation\\route\\Post",
            "app\\middleware\\AdminCheck",
            "app\\middleware\\AdminLog",
            "app\\middleware\\CrossDomain",
        ],
    )
    # 类注解
    text, n = re.subn(
        r"^class\s+(\w+)\s*$",
        lambda m: "#[RouteGroup('/api/admin/%s')]\n%s\nclass %s" % (prefix, ADMIN_AUTH_MW, m.group(1)),
        text,
        count=1,
        flags=re.M,
    )
    if n != 1:
        raise RuntimeError("class attr inject failed for " + rel)
    # 方法注解
    for name in CRUD_METHODS:
        text = annotate_method(text, name, f"#[Post('/{name}')]")
    write("app/controller/" + rel, text)


def build_admin_index():
    rel = "Admin/IndexController.php"
    text = transform_common(read(os.path.join(OLD, "app/controller", rel)))
    text = inject_use_statements(
        text,
        [
            "support\\annotation\\Middleware",
            "support\\annotation\\route\\RouteGroup",
            "support\\annotation\\route\\Get",
            "support\\annotation\\route\\Post",
            "app\\middleware\\AdminCheck",
            "app\\middleware\\AdminLog",
            "app\\middleware\\CrossDomain",
        ],
    )
    text = re.sub(
        r"^class\s+(\w+)\s*$",
        lambda m: "#[RouteGroup('/api/admin')]\nclass %s" % m.group(1),
        text,
        count=1,
        flags=re.M,
    )
    for method, verb, path, mw, name in ADMIN_INDEX_METHODS:
        args = "'%s'" % path
        if name is not None:
            args += ", '%s'" % name
        text = annotate_method(text, method, f"#[{verb}({args})]")
        text = annotate_method(text, method, mw)
    # 验证码：webman 2.x 改用官方 webman/captcha 插件
    text = text.replace(
        "            $data = app('captcha')->create('default', true);\n",
        "            $builder = new CaptchaBuilder();\n"
        "            $builder->build();\n"
        "            $data = ['img' => $builder->inline(), 'key' => $builder->getPhrase()];\n",
    )
    text = inject_use_statements(text, ["Webman\\Captcha\\CaptchaBuilder"])
    write("app/controller/" + rel, text)


def build_web_test():
    rel = "Web/TestController.php"
    text = transform_common(read(os.path.join(OLD, "app/controller", rel)))
    text = inject_use_statements(
        text,
        [
            "support\\annotation\\Middleware",
            "support\\annotation\\route\\RouteGroup",
            "support\\annotation\\route\\Get",
            "app\\middleware\\ApiLog",
            "app\\middleware\\CrossDomain",
        ],
    )
    text = re.sub(
        r"^class\s+(\w+)\s*$",
        lambda m: "#[RouteGroup('/open')]\n#[Middleware(CrossDomain::class, ApiLog::class)]\nclass %s" % m.group(1),
        text,
        count=1,
        flags=re.M,
    )
    text = annotate_method(text, "index", "#[Get('/test', '测试')]")
    write("app/controller/" + rel, text)


def build_web_index():
    rel = "Web/IndexController.php"
    text = transform_common(read(os.path.join(OLD, "app/controller", rel)))
    text = inject_use_statements(
        text,
        [
            "support\\annotation\\Middleware",
            "support\\annotation\\route\\RouteGroup",
            "support\\annotation\\route\\Post",
            "app\\middleware\\ApiLog",
            "app\\middleware\\CrossDomain",
        ],
    )
    text = re.sub(
        r"^class\s+(\w+)\s*$",
        lambda m: "#[RouteGroup('/open')]\n#[Middleware(CrossDomain::class, ApiLog::class)]\nclass %s" % m.group(1),
        text,
        count=1,
        flags=re.M,
    )
    text = annotate_method(text, "uploadPic", "#[Post('/uploadPic')]")
    text = annotate_method(text, "uploadFile", "#[Post('/uploadFile')]")
    write("app/controller/" + rel, text)


def copy_open_index():
    write("app/controller/Open/IndexController.php", read(os.path.join(OLD, "app/controller/Open/IndexController.php")))


for rel, prefix in CRUD:
    build_crud_controller(rel, prefix)
build_admin_index()
build_web_test()
build_web_index()
copy_open_index()

# ---------------------------------------------------------------- 3. 首页视图
write("app/view/index/view.html", read(os.path.join(OLD, "app/view/index/view.html")))

# ---------------------------------------------------------------- 4. SQL 备份
write("doc/sql_bak/web-2023-07-29.sql", read(os.path.join(OLD, "doc/sql_bak/web-2023-07-29.sql")))

# ---------------------------------------------------------------- 5. 清理骨架示例文件
for junk in [
    "app/controller/IndexController.php",
    "app/model/Test.php",
]:
    p = os.path.join(NEW, junk)
    if os.path.isfile(p):
        os.remove(p)
        written.append("(removed) " + junk)

print("done, %d files" % len(written))
for w in written:
    print("  " + w)
