<template>
	<div class="login_bg">
		<div class="login_adv">
			<div class="login_adv__glow login_adv__glow--1"></div>
			<div class="login_adv__glow login_adv__glow--2"></div>
			<div class="login_adv__grid"></div>
			<div class="login_adv__title">
				<div class="login_adv__badge">
					<el-icon><el-icon-notebook /></el-icon>
					一站式网站内容管理平台
				</div>
				<h2>ZX CMS</h2>
				<h4>网站内容管理后台</h4>
				<p>统一管理新闻、产品、下载、视频等站点内容，配套多语言、权限与日志体系。</p>
				<ul class="login_adv__points">
					<li>
						<span class="login_adv__icon"><el-icon><el-icon-notebook /></el-icon></span>
						<div>
							<b>内容管理</b>
							<em>新闻、产品、下载、视频集中维护</em>
						</div>
					</li>
					<li>
						<span class="login_adv__icon"><el-icon><el-icon-platform /></el-icon></span>
						<div>
							<b>多语言站点</b>
							<em>语言包与站点内容按语言区分</em>
						</div>
					</li>
					<li>
						<span class="login_adv__icon"><el-icon><el-icon-lock /></el-icon></span>
						<div>
							<b>权限体系</b>
							<em>管理员、权限组与菜单授权</em>
						</div>
					</li>
					<li>
						<span class="login_adv__icon"><el-icon><el-icon-odometer /></el-icon></span>
						<div>
							<b>系统监控</b>
							<em>运行状态、慢请求与容量总览</em>
						</div>
					</li>
				</ul>
			</div>
			<div class="login_adv__bottom">
				© {{ year }} {{ $CONFIG.APP_NAME }} · v{{ $CONFIG.APP_VER }}
			</div>
		</div>
		<div class="login_main">
			<div class="login_config">
				<el-button :icon="config.dark?'el-icon-sunny':'el-icon-moon'" circle type="info" @click="configDark"></el-button>
				<el-dropdown trigger="click" placement="bottom-end" @command="configLang">
					<el-button circle>
						<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" aria-hidden="true" role="img" width="1em" height="1em" preserveAspectRatio="xMidYMid meet" viewBox="0 0 512 512"><path d="M478.33 433.6l-90-218a22 22 0 0 0-40.67 0l-90 218a22 22 0 1 0 40.67 16.79L316.66 406h102.67l18.33 44.39A22 22 0 0 0 458 464a22 22 0 0 0 20.32-30.4zM334.83 362L368 281.65L401.17 362z" fill="currentColor"></path><path d="M267.84 342.92a22 22 0 0 0-4.89-30.7c-.2-.15-15-11.13-36.49-34.73c39.65-53.68 62.11-114.75 71.27-143.49H330a22 22 0 0 0 0-44H214V70a22 22 0 0 0-44 0v20H54a22 22 0 0 0 0 44h197.25c-9.52 26.95-27.05 69.5-53.79 108.36c-31.41-41.68-43.08-68.65-43.17-68.87a22 22 0 0 0-40.58 17c.58 1.38 14.55 34.23 52.86 83.93c.92 1.19 1.83 2.35 2.74 3.51c-39.24 44.35-77.74 71.86-93.85 80.74a22 22 0 1 0 21.07 38.63c2.16-1.18 48.6-26.89 101.63-85.59c22.52 24.08 38 35.44 38.93 36.1a22 22 0 0 0 30.75-4.9z" fill="currentColor"></path></svg>
					</el-button>
					<template #dropdown>
						<el-dropdown-menu>
							<el-dropdown-item v-for="item in lang" :key="item.value" :command="item" :class="{'selected':config.lang==item.value}">{{item.name}}</el-dropdown-item>
						</el-dropdown-menu>
					</template>
				</el-dropdown>
			</div>
			<div class="login-form">
				<div class="login-header">
					<div class="logo">
						<img :alt="$CONFIG.APP_NAME" src="img/logo.png">
						<label>{{ $CONFIG.APP_NAME }}</label>
					</div>
					<div class="login-header__sub">欢迎回来，请登录您的账号</div>
				</div>
				<el-tabs>
					<el-tab-pane :label="$t('login.accountLogin')" lazy>
						<password-form></password-form>
					</el-tab-pane>
<!--					<el-tab-pane :label="$t('login.mobileLogin')" lazy>-->
<!--						<phone-form></phone-form>-->
<!--					</el-tab-pane>-->
				</el-tabs>
				<template v-if="$CONFIG.MY_SHOW_LOGIN_OAUTH">
					<el-divider>{{ $t('login.signInOther') }}</el-divider>
					<div class="login-oauth">
						<el-button type="success" icon="sc-icon-wechat" circle @click="wechatLogin"></el-button>
					</div>
				</template>
				<div class="login-copyright">© {{ year }} {{ $CONFIG.APP_NAME }} · v{{ $CONFIG.APP_VER }}</div>
			</div>
		</div>
	</div>
	<el-dialog v-model="showWechatLogin" :title="$t('login.wechatLoginTitle')" :width="400" destroy-on-close>
		<div class="qrCodeLogin">
			<sc-qr-code class="qrCode" :text="WechatLoginCode" :size="200"></sc-qr-code>
			<p class="msg">{{$tc('login.wechatLoginMsg', 1)}}<br/>{{$tc('login.wechatLoginMsg', 2)}}</p>
			<div class="qrCodeLogin-result" v-if="isWechatLoginResult">
				<el-result icon="success" :title="$tc('login.wechatLoginResult', 1)" :sub-title="$tc('login.wechatLoginResult', 2)"></el-result>
			</div>
		</div>
	</el-dialog>
</template>

<script>
	import passwordForm from './components/passwordForm'
	import phoneForm from './components/phoneForm'
	import { useViewTagsStore, useKeepAliveStore, useIframeStore } from '@/store'

	export default {
		components: {
			passwordForm,
			phoneForm
		},
		data() {
			return {
				year: new Date().getFullYear(),
				config: {
					lang: this.$TOOL.data.get('APP_LANG') || this.$CONFIG.LANG,
					dark: this.$TOOL.data.get('APP_DARK') || false
				},
				lang: [
					{
						name: '简体中文',
						value: 'zh-cn',
					},
					{
						name: 'English',
						value: 'en',
					}
				],
				WechatLoginCode: "",
				showWechatLogin: false,
				isWechatLoginResult: false
			}
		},
		watch:{
			'config.dark'(val){
				if(val){
					document.documentElement.classList.add("dark")
					this.$TOOL.data.set("APP_DARK", val)
				}else{
					document.documentElement.classList.remove("dark")
					this.$TOOL.data.remove("APP_DARK")
				}
			},
			'config.lang'(val){
				this.$i18n.locale = val
				this.$TOOL.data.set("APP_LANG", val)
			}
		},
		created: function() {
			this.$TOOL.cookie.remove("TOKEN")
			this.$TOOL.data.remove("USER_INFO")
			this.$TOOL.data.remove("MENU")
			this.$TOOL.data.remove("PERMISSIONS")
			this.$TOOL.data.remove("DASHBOARDGRID")
			this.$TOOL.data.remove("grid")
			useViewTagsStore().clearViewTags()
			useKeepAliveStore().clearKeepLive()
			useIframeStore().clearIframeList()
			console.log('%c SCUI %c Gitee: https://gitee.com/lolicode/scui', 'background:#666;color:#fff;border-radius:3px;', '')
		},
		methods: {
			configDark(){
				this.config.dark = this.config.dark ? false : true
			},
			configLang(command){
				this.config.lang = command.value
			},
			wechatLogin(){
				this.showWechatLogin = true
				this.WechatLoginCode = "SCUI-823677237287236-" + new Date().getTime()
				this.isWechatLoginResult = false
				setTimeout(()=>{
					this.isWechatLoginResult = true
				},3000)
			}
		}
	}
</script>

<style scoped>
	.login_bg {
		--login-brand-1: #2b5cff;
		--login-brand-2: #6a3df5;
		--login-brand-3: #9b37e8;
		width: 100%;height: 100%;background: #eef2f9;display: flex;
	}

	/* 左栏：品牌渐变 + 漂浮光斑 + 网格纹理 */
	.login_adv {
		width: 42%;min-width: 460px;position: relative;overflow: hidden;color: #fff;
		display: flex;align-items: center;
		background: linear-gradient(150deg, #1f4dff 0%, var(--login-brand-2) 52%, var(--login-brand-3) 100%);
	}
	.login_adv__glow {
		position: absolute;border-radius: 50%;pointer-events: none;
		background: rgba(255,255,255,0.14);
		filter: blur(10px);
		animation: loginFloat 16s ease-in-out infinite;
	}
	.login_adv__glow--1 {width: 520px;height: 520px;top: -170px;right: -150px;}
	.login_adv__glow--2 {
		width: 360px;height: 360px;bottom: -130px;left: -110px;
		background: rgba(255,255,255,0.10);animation-delay: -8s;animation-duration: 20s;
	}
	.login_adv__grid {
		position: absolute;inset: 0;pointer-events: none;opacity: .5;
		background-image:
			linear-gradient(rgba(255,255,255,0.055) 1px, transparent 1px),
			linear-gradient(90deg, rgba(255,255,255,0.055) 1px, transparent 1px);
		background-size: 56px 56px;
		mask-image: radial-gradient(560px 420px at 20% 30%, #000 20%, transparent 78%);
		-webkit-mask-image: radial-gradient(560px 420px at 20% 30%, #000 20%, transparent 78%);
	}
	.login_adv__title {padding: 56px 56px 96px;position: relative;z-index: 2;max-width: 640px;}
	.login_adv__badge {
		display: inline-flex;align-items: center;gap: 6px;
		font-size: 12px;letter-spacing: .5px;color: rgba(255,255,255,0.92);
		background: rgba(255,255,255,0.12);border: 1px solid rgba(255,255,255,0.18);
		padding: 6px 12px;border-radius: 999px;backdrop-filter: blur(6px);
		margin-bottom: 22px;
	}
	.login_adv__title h2 {
		font-size: clamp(40px, 4vw, 52px);line-height: 1.1;
		letter-spacing: 1px;font-weight: 800;
		text-shadow: 0 12px 30px rgba(16,24,64,0.22);
	}
	.login_adv__title h4 {font-size: 21px;margin-top: 14px;font-weight: 600;color: rgba(255,255,255,0.96);}
	.login_adv__title p {
		font-size: 14px;margin-top: 14px;line-height: 1.9;
		color: rgba(255,255,255,0.76);max-width: 440px;
	}
	.login_adv__points {list-style: none;margin: 34px 0 0;padding: 0;max-width: 470px;}
	.login_adv__points li {
		display: flex;align-items: center;
		padding: 13px 16px;margin-bottom: 11px;
		border-radius: 14px;
		background: rgba(255,255,255,0.085);
		border: 1px solid rgba(255,255,255,0.13);
		backdrop-filter: blur(8px);
		transition: background-color .25s, transform .25s;
	}
	.login_adv__points li:hover {background: rgba(255,255,255,0.15);transform: translateX(4px);}
	.login_adv__points li:last-child {margin-bottom: 0;}
	.login_adv__icon {
		width: 36px;height: 36px;border-radius: 11px;margin-right: 14px;flex-shrink: 0;
		background: rgba(255,255,255,0.16);display: flex;align-items: center;justify-content: center;
		font-size: 18px;box-shadow: inset 0 0 0 1px rgba(255,255,255,0.14);
	}
	.login_adv__points b {display: block;font-size: 14px;font-weight: 600;letter-spacing: .3px;}
	.login_adv__points em {
		display: block;font-style: normal;font-size: 12.5px;margin-top: 3px;
		color: rgba(255,255,255,0.68);
	}
	.login_adv__bottom {
		position: absolute;left: 0;right: 0;bottom: 0;color: rgba(255,255,255,0.62);
		padding: 28px 56px;z-index: 3;font-size: 13px;letter-spacing: .3px;
	}

	/* 右栏：浅色渐变 + 卡片式登录框 */
	.login_main {
		flex: 1;overflow: auto;display: flex;padding: 28px;position: relative;
		background:
			radial-gradient(760px 520px at 88% 8%, rgba(43,92,255,0.10), transparent 62%),
			radial-gradient(620px 480px at 92% 96%, rgba(155,55,232,0.10), transparent 62%),
			#f6f8fc;
	}
	.login-form {
		width: 420px;margin: auto;padding: 40px 40px 30px;position: relative;z-index: 2;
		background: var(--el-bg-color, #fff);border-radius: 20px;
		border: 1px solid rgba(255,255,255,0.9);
		box-shadow: 0 24px 60px rgba(28,40,80,0.10), 0 4px 12px rgba(28,40,80,0.05);
	}
	.login-form::before {
		content: "";position: absolute;top: 0;left: 32px;right: 32px;height: 3px;border-radius: 0 0 3px 3px;
		background: linear-gradient(90deg, transparent, var(--login-brand-1), var(--login-brand-3), transparent);
		opacity: .8;
	}
	.login-header {margin-bottom: 22px;}
	.login-header .logo {display: flex;align-items: center;}
	.login-header .logo img {width: 46px;height: 46px;border-radius: 13px;vertical-align: bottom;margin-right: 13px;box-shadow: 0 6px 16px rgba(28,40,80,0.10);}
	.login-header .logo label {font-size: 25px;font-weight: 700;letter-spacing: .5px;}
	.login-header__sub {margin-top: 12px;font-size: 14px;color: var(--el-text-color-secondary, #909399);}
	.login-oauth {display: flex;justify-content:space-around;}
	.login-form .el-divider {margin-top:40px;}
	.login-copyright {
		margin-top: 26px;text-align: center;font-size: 12px;
		color: var(--el-text-color-placeholder, #a8abb2);letter-spacing: .3px;
	}

	/* 顶部「账号登录」页签：收敛成一条细分隔线 */
	.login-form:deep(.el-tabs__header) {margin-bottom: 22px;}
	.login-form:deep(.el-tabs__nav-wrap::after) {height: 1px;background: var(--el-border-color-lighter);}
	.login-form:deep(.el-tabs__item) {height: 42px;padding: 0 4px;font-size: 15px;font-weight: 600;}
	.login-form:deep(.el-tabs__active-bar) {height: 2px;border-radius: 2px;}

	/* 输入框：浅灰底 + 聚焦白底描边，统一 46px 高度 */
	.login-form:deep(.el-form-item) {margin-bottom: 20px;}
	.login-form:deep(.el-input__wrapper) {
		height: 46px;padding: 0 14px;border-radius: 10px;
		background: var(--el-fill-color-light, #f5f7fb);
		box-shadow: 0 0 0 1px transparent inset;
		transition: background-color .2s, box-shadow .2s;
	}
	.login-form:deep(.el-input__wrapper:hover) {background: var(--el-fill-color, #eef2f9);}
	.login-form:deep(.el-input__wrapper.is-focus) {
		background: var(--el-bg-color-overlay, #fff);
		box-shadow: 0 0 0 1px var(--el-color-primary) inset, 0 0 0 4px rgba(43,92,255,0.10);
	}
	/* 覆盖浏览器自动填充的黄/蓝色块（账号、密码都会被自动填充） */
	.login-form:deep(.el-input__inner) {
		-webkit-box-shadow: 0 0 0 1000px var(--el-fill-color-light, #f5f7fb) inset !important;
		-webkit-text-fill-color: var(--el-text-color-primary, #303133) !important;
		transition: background-color 99999s ease-out 0s;
	}
	.login-form:deep(.el-input__wrapper.is-focus .el-input__inner) {
		-webkit-box-shadow: 0 0 0 1000px var(--el-bg-color-overlay, #fff) inset !important;
	}
	/* 选中文字不要整块深蓝色 */
	.login-form:deep(.el-input__inner::selection) {background: rgba(43,92,255,0.16);}
	.login-form:deep(.el-input__prefix) {color: var(--el-text-color-placeholder);}
	.login-form:deep(.el-input__suffix) {color: var(--el-text-color-placeholder);}

	/* 登录按钮：品牌渐变色，与左栏呼应 */
	.login-form:deep(.login-submit) {
		height: 46px;border: 0;border-radius: 10px;font-size: 16px;font-weight: 600;letter-spacing: 2px;
		background: linear-gradient(135deg, var(--login-brand-1) 0%, var(--login-brand-2) 100%);
		box-shadow: 0 10px 22px rgba(43,92,255,0.28);
	}
	.login-form:deep(.login-submit:hover) {
		background: linear-gradient(135deg, #3f6bff 0%, #7a4ff8 100%);
		box-shadow: 0 12px 26px rgba(43,92,255,0.34);
	}
	.login-form:deep(.login-submit:active) {transform: translateY(1px);}
	.login-form:deep(.el-checkbox__label) {font-size: 13px;color: var(--el-text-color-secondary, #909399);}

	.login-form:deep(.login-reg) {font-size: 14px;color: var(--el-text-color-primary);}
	.login-form:deep(.login-reg) a {color: var(--el-color-primary);}
	.login-form:deep(.login-reg) a:hover {color: var(--el-color-primary-light-3);}

	.login_config {position: absolute;top:20px;right: 20px;z-index: 3;}
	.login_config :deep(.el-button) {
		background: rgba(255,255,255,0.85);border-color: rgba(28,40,80,0.08);color: #5b6478;
		box-shadow: 0 2px 8px rgba(28,40,80,0.06);
	}
	.login_config :deep(.el-button:hover) {background: #fff;color: var(--el-color-primary);border-color: var(--el-color-primary-light-7);}

	.login-form:deep(.login-msg-yzm) {display: flex;width: 100%;}
	.login-form:deep(.login-msg-yzm) .el-button {margin-left: 10px;--el-button-size:42px;}

	.login-form:deep(.login-code) {display: flex;width: 100%;align-items: center;}
	.login-form:deep(.login-code) .el-input {flex: 1;}
	.login-form:deep(.login-code-img) {
		width: 132px;height: 46px;margin-left: 10px;flex-shrink: 0;
		border: 1px solid var(--el-border-color-lighter);border-radius: 10px;
		cursor: pointer;object-fit: cover;background: #fff;
	}
	.login-form:deep(.login-code-img--loading) {
		display: flex;align-items: center;justify-content: center;
		font-size: 18px;color: var(--el-text-color-placeholder);
		background: var(--el-fill-color-light);user-select: none;
	}
	.login-form:deep(.login-code-img--loading:hover) {color: var(--el-color-primary);}

	/* 暗色：避免浅色渐变刺眼 */
	html.dark .login_main {
		background:
			radial-gradient(760px 520px at 88% 8%, rgba(43,92,255,0.14), transparent 62%),
			radial-gradient(620px 480px at 92% 96%, rgba(155,55,232,0.14), transparent 62%),
			#14161b;
	}
	html.dark .login-form {border-color: rgba(255,255,255,0.06);box-shadow: 0 24px 60px rgba(0,0,0,0.45);}
	html.dark .login_config :deep(.el-button) {
		background: rgba(255,255,255,0.08);border-color: rgba(255,255,255,0.10);color: #c9ccd6;
		box-shadow: none;
	}
	html.dark .login_config :deep(.el-button:hover) {
		background: rgba(255,255,255,0.14);color: #fff;border-color: rgba(255,255,255,0.18);
	}

	.qrCodeLogin {text-align: center;position: relative;padding: 20px 0;}
	.qrCodeLogin img.qrCode {background: #fff;padding:20px;border-radius:10px;}
	.qrCodeLogin p.msg {margin-top: 15px;}
	.qrCodeLogin .qrCodeLogin-result {position: absolute;top:0;left:0;right: 0;bottom: 0;text-align: center;background: var(--el-mask-color);}

	@keyframes loginFloat {
		0%, 100% {transform: translate3d(0, 0, 0) scale(1);}
		50% {transform: translate3d(-18px, 22px, 0) scale(1.06);}
	}
	@media (prefers-reduced-motion: reduce) {
		.login_adv__glow {animation: none;}
	}

	@media (max-width: 1280px){
		.login_adv {min-width: 400px;}
		.login_adv__title {padding: 48px 40px 92px;}
		.login_adv__bottom {padding: 28px 40px;}
		.login-form {width: 400px;}
	}
	@media (max-width: 1100px){
		.login_adv {display: none;}
		.login_main {padding: 28px;}
		.login-form {width: 100%;max-width: 420px;}
	}
	@media (max-width: 640px){
		.login_main {display: block;padding: 0 0 24px;}
		.login_main .login_config {position: static;padding: 16px 20px 0;text-align: right;}
		.login-form {
			width: 100%;max-width: 420px;margin: 0 auto;padding: 24px 22px 28px;
			background: transparent;border: 0;box-shadow: none;border-radius: 0;
		}
		.login-form::before {display: none;}
		.login-copyright {margin-top: 20px;}
	}
</style>
