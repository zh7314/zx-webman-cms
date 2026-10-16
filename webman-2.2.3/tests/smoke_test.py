# -*- coding: utf-8 -*-
"""webman-2.2.3 CMS 冒烟测试（对齐本地 phpstudy MySQL: web 库 root/root）"""
import json
import os
import subprocess
import sys
import urllib.request
import urllib.error

# 服务地址可用环境变量 SMOKE_BASE 或第一个命令行参数覆盖
BASE = (os.environ.get("SMOKE_BASE") or (sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8787")).rstrip("/")
TOKEN = None

# 关闭代理
opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))
opener.addheaders = [("User-Agent", "smoke-test")]

results = []


def call(method, path, data=None, token=False, token_value=None):
    url = BASE + path
    body = None
    headers = {}
    if data is not None:
        body = json.dumps(data).encode()
        headers["Content-Type"] = "application/json"
    if token:
        headers["X-Token"] = token_value if token_value is not None else TOKEN
    req = urllib.request.Request(url, data=body, headers=headers, method=method)
    try:
        with opener.open(req, timeout=15) as resp:
            text = resp.read().decode("utf-8", "replace")
            return resp.status, text, dict(resp.headers)
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("utf-8", "replace"), dict(e.headers)


def check(name, cond, detail=""):
    results.append((name, bool(cond), detail))
    print(("  [PASS] " if cond else "  [FAIL] ") + name
          + (("  -> " + detail) if detail and not cond else ""))


def jget(text):
    try:
        return json.loads(text)
    except Exception:
        return None


def redis_get(key):
    """读取 Redis 里的验证码答案（登录校验用的一次性验证码）。

    验证码答案只存在服务端 Redis，接口不会下发，端到端测试因此需要直接读 Redis。
    默认走本机 docker 编排的 cms-redis 容器，可用环境变量 SMOKE_REDIS_CMD 覆盖，例如：
        SMOKE_REDIS_CMD="docker exec cms-redis redis-cli GET"   # 默认
    读不到时返回 None，调用方据此给出提示。
    """
    cmd = os.environ.get("SMOKE_REDIS_CMD") or "docker exec cms-redis redis-cli GET"
    try:
        out = subprocess.run(cmd.split() + [key], capture_output=True, text=True, timeout=20)
        return (out.stdout or "").strip() or None
    except Exception:
        return None


def ddata(d, *keys, default=None):
    """安全读取响应里的 data 字段（接口报错时 data 是堆栈字符串，直接 .get 会抛 AttributeError）"""
    cur = (d or {}).get("data")
    for k in keys:
        if not isinstance(cur, dict):
            return default
        cur = cur.get(k)
    return default if cur is None else cur


def fresh_captcha():
    """取一组新的验证码，返回 (key, 答案)。验证码一次性，每个登录用例都要重新取。"""
    st, body, _ = call("GET", "/api/admin/getCaptcha")
    d = jget(body) or {}
    key = d.get("data", {}).get("key")
    return key, (redis_get("admin_captcha:" + key) if key else None)


def login_payload(username, password, code=None, key=None):
    """code/key 为 None 时不带该字段（用于测试「缺验证码」分支）"""
    data = {"username": username, "password": password}
    if code is not None:
        data["code"] = code
    if key is not None:
        data["captchaKey"] = key
    return data


print("=" * 78)
print("webman-2.2.3 CMS 冒烟测试  " + BASE)
print("=" * 78)

# ---------------------------------------------------------------- 基础
print("\n[1] 基础路由与兜底")
st, body, hdr = call("GET", "/")
check("GET / 首页 200", st == 200, f"status={st}")

st, body, hdr = call("GET", "/not-exist/xyz")
d = jget(body)
check("GET 不存在路径 -> 404 JSON 兜底", st == 200 and d and d.get("code") == 404, body[:120])

st, body, hdr = call("OPTIONS", "/api/admin/login")
check("OPTIONS 预检 -> 204", st == 204, f"status={st}")
check("OPTIONS 带 CORS 头", "Access-Control-Allow-Origin" in hdr, str(list(hdr.keys())))

# 说明：旧项目 config/route.php 已将 Route::fallback 设为“HTTP 200 + code=404”的 JSON 兜底，
#       它会拦截所有未命中路由（含方法不匹配），因此这里不存在 405 分支。行为与旧版一致。
st, body, hdr = call("GET", "/api/admin/getMenu")
d = jget(body)
check("POST 路由被 GET 访问 -> 落 fallback 404 JSON（与旧版一致，无 405）",
      st == 200 and d and d.get("code") == 404, body[:120])

# ---------------------------------------------------------------- 登录与验证码
print("\n[2] 登录、验证码与鉴权")
st, body, hdr = call("GET", "/api/admin/getCaptcha")
d = jget(body)
check("GET /api/admin/getCaptcha -> 200", d and d.get("code") == 200, body[:120])
check("验证码返回 base64 图片",
      str(ddata(d, "img", default="")).startswith("data:image/"),
      str(ddata(d, "img", default=""))[:40])

CAP_KEY = (d or {}).get("data", {}).get("key")
CAP_PHRASE = redis_get("admin_captcha:" + CAP_KEY) if CAP_KEY else None
check("验证码下发随机 key（非答案本身，未泄漏）",
      bool(CAP_KEY) and bool(CAP_PHRASE) and CAP_PHRASE != CAP_KEY,
      f"key={CAP_KEY} phrase={CAP_PHRASE}")
if not CAP_PHRASE:
    print("  !! 读不到 Redis 中的验证码答案，登录相关用例无法继续。")
    print("     请确认容器 cms-redis 在运行，或用 SMOKE_REDIS_CMD 指定读取命令。")
    sys.exit(2)

# 正确账号 + 正确验证码
k1, p1 = fresh_captcha()
st, body, hdr = call("POST", "/api/admin/login", login_payload("admin", "admin", p1, k1))
d = jget(body)
check("POST /api/admin/login 正确账号+验证码 -> 200", d and d.get("code") == 200, body[:160])
if d and d.get("code") == 200:
    TOKEN = d["data"]["token"]
    check("登录返回 token", bool(TOKEN))
    check("登录返回 tokenKey=X-Token", d["data"].get("tokenKey") == "X-Token")
    check("登录返回 userInfo", bool(d["data"].get("userInfo")))

# 验证码大小写不敏感
k2, p2 = fresh_captcha()
st, body, hdr = call("POST", "/api/admin/login", login_payload("admin", "admin", p2.swapcase(), k2))
d = jget(body)
check("验证码大小写不敏感 -> 200", d and d.get("code") == 200, str(d and d.get("msg"))[:80])

# 同一验证码重放（服务端比对后即销毁）
k3, p3 = fresh_captcha()
call("POST", "/api/admin/login", login_payload("admin", "admin", p3, k3))
st, body, hdr = call("POST", "/api/admin/login", login_payload("admin", "admin", p3, k3))
d = jget(body)
check("同一验证码重放 -> 拒绝", d and d.get("code") != 200, str(d and d.get("msg"))[:80])

# 缺验证码 / 验证码错误
k4, _ = fresh_captcha()
st, body, hdr = call("POST", "/api/admin/login", login_payload("admin", "admin", None, k4))
d = jget(body)
check("缺验证码 -> 400 且提示不能为空",
      d and d.get("code") == 400 and "验证码" in str(d.get("msg")), str(d and d.get("msg"))[:80])

k5, _ = fresh_captcha()
st, body, hdr = call("POST", "/api/admin/login", login_payload("admin", "admin", "zzzzz", k5))
d = jget(body)
check("验证码错误 -> 400",
      d and d.get("code") == 400 and "验证码" in str(d.get("msg")), str(d and d.get("msg"))[:80])

# 错误密码（验证码正确，确保走到密码校验）
k6, p6 = fresh_captcha()
st, body, hdr = call("POST", "/api/admin/login", login_payload("admin", "wrong-pwd", p6, k6))
d = jget(body)
check("错误密码 -> 400", d and d.get("code") == 400, body[:120])
check("错误密码返回 msg", d and "密码错误" in str(d.get("msg")), str(d and d.get("msg"))[:80])

st, body, hdr = call("POST", "/api/admin/login", {})
d = jget(body)
check("缺少参数 -> 400", d and d.get("code") == 400, body[:120])

# 后端是单点登录（admin.token 每次登录都会覆盖，见 LoginService::login），
# 上面若干次登录已让先前的 token 失效，这里重新登录取最新 token 供后续用例使用。
k7, p7 = fresh_captcha()
st, body, hdr = call("POST", "/api/admin/login", login_payload("admin", "admin", p7, k7))
d = jget(body)
check("重新登录刷新 token（供后续用例）", d and d.get("code") == 200, body[:120])
if d and d.get("code") == 200:
    TOKEN = d["data"]["token"]

st, body, hdr = call("POST", "/api/admin/getMenu", {}, token=True, token_value="")
d = jget(body)
check("无 token -> 401", d and d.get("code") == 401, body[:120])

st, body, hdr = call("POST", "/api/admin/getMenu", {}, token=True, token_value="bad-token-xxx")
d = jget(body)
check("错误 token -> 401", d and d.get("code") == 401, body[:120])

# 记录基线：后续只校验本轮新增的 request_log 记录
baseline = 0
st, body, hdr = call("POST", "/api/admin/requestLog/getList", {"page": 1, "pageSize": 1}, token=True)
d = jget(body)
if d and d.get("code") == 200 and d["data"]["list"]:
    baseline = d["data"]["list"][0]["id"]
print(f"  (request_log 基线 id = {baseline}，仅校验 id > {baseline} 的记录)")

# ---------------------------------------------------------------- admin 非资源接口
print("\n[3] 后台公共接口（需登录）")
for path, key in [
    ("/api/admin/getInfo", "name"),
    ("/api/admin/getMenu", "menu"),
    ("/api/admin/getGroupTree", None),
    ("/api/admin/getMenuTree", None),
    ("/api/admin/getDownloadCateTree", None),
    ("/api/admin/getNewsCateTree", None),
    ("/api/admin/getProductCateTree", None),
    ("/api/admin/getVideoCateTree", None),
    ("/api/admin/getBannerCateTree", None),
]:
    st, body, hdr = call("POST", path, {}, token=True)
    d = jget(body)
    ok = bool(d) and d.get("code") == 200
    if ok and key:
        ok = bool(d.get("data", {}).get(key)) if isinstance(d.get("data"), dict) else bool(d.get("data"))
    check(f"POST {path}", ok, body[:140])

st, body, hdr = call("POST", "/api/admin/getVersion", {}, token=True)
d = jget(body)
check("POST /api/admin/getVersion -> 200", d and d.get("code") == 200, body[:120])

st, body, hdr = call("GET", "/api/admin/getCaptcha")
d = jget(body)
check("GET /api/admin/getCaptcha -> 200 (免登录)", d and d.get("code") == 200, body[:120])
check("验证码返回 base64 图片",
      str(ddata(d, "img", default="")).startswith("data:image/"),
      str(ddata(d, "img", default=""))[:40])
check("验证码下发随机 key（非答案）", bool(ddata(d, "key")), str(ddata(d, "key"))[:32])

# ---------------------------------------------------------------- 24 个资源 getList
RESOURCES = [
    "admin", "adminGroup", "adminLog", "adminPermission", "banner", "bannerCate",
    "config", "download", "downloadCate", "feedback", "file", "friendLink",
    "jobOffers", "lang", "message", "news", "newsCate", "platform", "product",
    "productCate", "requestLog", "seo", "video", "videoCate",
]

print("\n[4] 24 个资源分页查询 getList")
bad = []
total = 0
for r in RESOURCES:
    st, body, hdr = call("POST", f"/api/admin/{r}/getList", {"page": 1, "pageSize": 3}, token=True)
    d = jget(body)
    ok = (bool(d) and d.get("code") == 200 and isinstance(d.get("data"), dict)
          and "count" in d["data"] and "list" in d["data"])
    if ok:
        total += d["data"]["count"]
    else:
        bad.append((r, body[:90]))
check("24/24 资源 getList 全部返回 count/list", not bad, str(bad))
print(f"  (24 张表记录数合计 count = {total})")

print("\n[5] 抽样查询 getOne / getAll")
st, body, hdr = call("POST", "/api/admin/news/getOne", {"id": 241}, token=True)
d = jget(body)
check("news/getOne id=241 -> 200", d and d.get("code") == 200, body[:140])
check("news/getOne 富文本 content 已解码",
      d and "<p>" in str(ddata(d, "content", default="")),
      str(ddata(d, "content", default=""))[:60])

st, body, hdr = call("POST", "/api/admin/news/getOne", {"id": 99999999}, token=True)
d = jget(body)
check("news/getOne 不存在 id -> 400", d and d.get("code") == 400, body[:120])

st, body, hdr = call("POST", "/api/admin/banner/getAll", {}, token=True)
d = jget(body)
check("banner/getAll -> 200 且为数组", d and d.get("code") == 200 and isinstance(d.get("data"), list), body[:120])

st, body, hdr = call("POST", "/api/admin/adminGroup/getAll", {}, token=True)
d = jget(body)
check("adminGroup/getAll 数组字段已转换 (permission_ids 为数组)",
      d and d.get("code") == 200 and isinstance((d.get("data") or [{}])[0].get("permission_ids"), list),
      body[:200])

# ---------------------------------------------------------------- 写入链路
print("\n[6] 写入链路 add -> getAll -> save -> getOne -> delete（feedback 表）")
MARK = "smoke_test_2026"

# 旧版 add() 不校验 id、也不校验空数据，空 body 会插入一条全空记录（行为与旧项目逐字一致）。
# 这里只验证“能插入”，随后立即清理，保证不污染业务数据。
st, body, hdr = call("POST", "/api/admin/feedback/add", {}, token=True)
d = jget(body)
check("feedback/add 空数据 -> 200（旧版无空值校验，行为一致）", d and d.get("code") == 200, body[:120])
blank_id = None
if d and d.get("code") == 200:
    st, body, hdr = call("POST", "/api/admin/feedback/getAll", {"nick_name": ""}, token=True)
    d2 = jget(body)
    if d2 and d2.get("code") == 200 and d2.get("data"):
        blank_id = d2["data"][0]["id"]
    if blank_id:
        call("POST", "/api/admin/feedback/delete", {"id": blank_id}, token=True)
        print(f"  (已自动清理空数据记录 id={blank_id})")

st, body, hdr = call("POST", "/api/admin/feedback/add",
                     {"nick_name": MARK, "contact": "smoke@test.com", "content": "冒烟测试内容",
                      "platform": "PC", "lang": "zh-CN"}, token=True)
d = jget(body)
check("feedback/add -> 200", d and d.get("code") == 200, body[:160])

new_id = None
st, body, hdr = call("POST", "/api/admin/feedback/getAll", {"nick_name": MARK}, token=True)
d = jget(body)
if d and d.get("code") == 200 and d.get("data"):
    new_id = d["data"][0]["id"]
check("add 后可查到新记录", bool(new_id), body[:160])

if new_id:
    st, body, hdr = call("POST", "/api/admin/feedback/save",
                         {"id": new_id, "nick_name": MARK, "content": "冒烟测试内容-已修改",
                          "contact": "smoke@test.com", "platform": "PC", "lang": "zh-CN"}, token=True)
    d = jget(body)
    check("feedback/save -> 200", d and d.get("code") == 200, body[:160])

    st, body, hdr = call("POST", "/api/admin/feedback/getOne", {"id": new_id}, token=True)
    d = jget(body)
    check("save 后内容已更新",
          d and d.get("code") == 200 and ddata(d, "content") == "冒烟测试内容-已修改",
          str(ddata(d, "content", default=""))[:60])

st, body, hdr = call("POST", "/api/admin/feedback/save", {"content": "缺少id"}, token=True)
d = jget(body)
check("feedback/save 缺 id -> 400", d and d.get("code") == 400, body[:120])

if new_id:
    st, body, hdr = call("POST", "/api/admin/feedback/delete", {"id": new_id}, token=True)
    d = jget(body)
    check("feedback/delete -> 200", d and d.get("code") == 200, body[:160])

    st, body, hdr = call("POST", "/api/admin/feedback/getAll", {"nick_name": MARK}, token=True)
    d = jget(body)
    check("delete 后已查不到（测试数据已清理）", d and d.get("code") == 200 and not d.get("data"), body[:160])

# ---------------------------------------------------------------- /open 前台
print("\n[7] /open 前台开放接口（ApiLog 中间件）")
st, body, hdr = call("GET", "/open/test")
d = jget(body)
check("GET /open/test -> 200 JSON", st == 200 and d and d.get("path") == "/open/test", body[:120])

for _ in range(4):
    call("GET", "/open/test")

st, body, hdr = call("POST", "/open/uploadPic", {})
d = jget(body)
check("POST /open/uploadPic 无文件 -> 400", d and d.get("code") == 400, body[:120])

# ---------------------------------------------------------------- 日志
print("\n[8] 请求日志（webman 2.x 无 terminate，已在 process 内回写）")
st, body, hdr = call("POST", "/api/admin/requestLog/getList", {"page": 1, "pageSize": 20}, token=True)
d = jget(body)
rows = [r for r in (ddata(d, "list") or []) if r.get("id", 0) > baseline]
check(f"本轮新增 request_log 记录 {len(rows)} 条", len(rows) >= 5, str(len(rows)))
check("本轮 request_log.return_at 全部回写",
      rows and all(r.get("return_at") for r in rows),
      str([(r.get("id"), r.get("return_at")) for r in rows if not r.get("return_at")])[:160])
check("本轮 request_log.data 全部回写",
      rows and all(r.get("data") for r in rows),
      str([(r.get("id"), r.get("url")) for r in rows if not r.get("data")])[:160])

st, body, hdr = call("POST", "/api/admin/adminLog/getList", {"page": 1, "pageSize": 5}, token=True)
d = jget(body)
rows = ddata(d, "list") or []
check("adminLog/getList 有数据（AdminLog 中间件生效）", len(rows) > 0, body[:120])
check("admin_log.admin_id 已记录（AdminCheck 先于 AdminLog）",
      rows and any(r.get("admin_id") for r in rows),
      str([r.get("admin_id") for r in rows])[:120])

# ---------------------------------------------------------------- 汇总
print("\n" + "=" * 78)
passed = sum(1 for _, ok, _ in results if ok)
failed = [n for n, ok, _ in results if not ok]
print(f"结果：{passed}/{len(results)} 通过")
if failed:
    print("失败项：")
    for f in failed:
        print("  - " + f)
else:
    print("全部通过")
print("=" * 78)
