<template>
	<div class="user-bar">
		<button type="button" class="user-bar__icon hidden-sm-and-down" title="全屏" @click="screen">
			<el-icon><el-icon-full-screen /></el-icon>
		</button>
		<button type="button" class="user-bar__icon" title="任务中心" @click="tasks">
			<el-icon><el-icon-sort /></el-icon>
		</button>
		<button type="button" class="user-bar__icon" title="消息" @click="showMsg">
			<el-badge :hidden="msgList.length==0" :value="msgList.length" class="badge" type="danger">
				<el-icon><el-icon-chat-dot-round /></el-icon>
			</el-badge>
		</button>
		<button type="button" class="user-bar__icon" :title="dark?'浅色模式':'深色模式'" @click="toggleDark">
			<el-icon><el-icon-sunny v-if="dark"/><el-icon-moon v-else /></el-icon>
		</button>
		<div class="user-bar__divider"></div>
		<el-dropdown class="user" trigger="click" @command="handleUser">
			<div class="user-card">
				<el-avatar :size="34" :src="avatar" class="user-card__avatar" @error="avatar = ''">{{ userNameF }}</el-avatar>
				<div class="user-card__meta">
					<strong>{{ userName }}</strong>
					<span>{{ roleLabel }}</span>
				</div>
				<el-icon class="user-card__arrow"><el-icon-arrow-down /></el-icon>
			</div>
			<template #dropdown>
				<el-dropdown-menu class="user-menu">
					<div class="user-menu__head">
						<strong>{{ userName }}</strong>
						<span>{{ roleLabel }}</span>
					</div>
					<el-dropdown-item command="uc"><el-icon><el-icon-user /></el-icon>账号信息</el-dropdown-item>
					<el-dropdown-item command="clearCache"><el-icon><el-icon-delete /></el-icon>清除缓存</el-dropdown-item>
					<el-dropdown-item divided command="outLogin"><el-icon><el-icon-switch-button /></el-icon>退出登录</el-dropdown-item>
				</el-dropdown-menu>
			</template>
		</el-dropdown>
	</div>

	<el-drawer title="新消息" v-model="msg" :size="400" append-to-body destroy-on-close>
		<el-container>
			<el-main class="nopadding">
				<el-scrollbar>
					<ul class="msg-list">
						<li v-for="item in msgList" v-bind:key="item.id">
							<a :href="item.link" target="_blank">
								<div class="msg-list__icon">
									<el-badge is-dot type="danger">
										<el-avatar :size="40" :src="item.avatar"></el-avatar>
									</el-badge>
								</div>
								<div class="msg-list__main">
									<h2>{{item.title}}</h2>
									<p>{{item.describe}}</p>
								</div>
								<div class="msg-list__time">
									<p>{{item.time}}</p>
								</div>
							</a>
						</li>
						<el-empty v-if="msgList.length==0" description="暂无新消息" :image-size="100"></el-empty>
					</ul>
				</el-scrollbar>
			</el-main>
			<el-footer>
				<el-button type="primary">消息中心</el-button>
				<el-button @click="markRead">全部设为已读</el-button>
			</el-footer>
		</el-container>
	</el-drawer>

	<el-drawer v-model="tasksVisible" :size="450" title="任务中心" destroy-on-close>
		<tasks></tasks>
	</el-drawer>
</template>

<script>
	import tasks from './tasks.vue'

	export default {
		components: {
			tasks
		},
		data(){
			return {
				userName: "",
				userNameF: "",
				avatar: "",
				roleLabel: "管理员",
				dark: false,
				tasksVisible: false,
				msg: false,
				msgList: [
					{
						id: 1,
						type: 'user',
						avatar: "img/avatar.jpg",
						title: "Skuya",
						describe: "如果喜欢就点个星星支持一下哦",
						link: "https://gitee.com/lolicode/scui",
						time: "5分钟前"
					},
					{
						id: 2,
						type: 'user',
						avatar: "img/avatar2.gif",
						title: "Lolowan",
						describe: "点进去Gitee获取最新开源版本",
						link: "https://gitee.com/lolicode/scui",
						time: "14分钟前"
					},
					{
						id: 3,
						type: 'system',
						avatar: "img/logo.png",
						title: "感谢登录SCUI Admin",
						describe: "Vue 3.0 + Vue-Router 4.0 + ElementPlus + Axios 后台管理系统。",
						link: "https://gitee.com/lolicode/scui",
						time: "2020年7月24日"
					}
				]
			}
		},
		created() {
			var userInfo = this.$TOOL.data.get("USER_INFO") || {};
			this.userName = userInfo.userName || "管理员";
			this.userNameF = this.userName.substring(0,1);
			let avatar = (userInfo.avatar || "").replace(/\\/g, "/");
			try {
				if (avatar) {
					const url = new URL(avatar, window.location.origin);
					if (url.hostname !== window.location.hostname) avatar = "";
				}
			} catch (e) {
				avatar = "";
			}
			this.avatar = avatar;
			const roleMap = { SA: '超级管理员', admin: '管理员', Auditor: '审计员' };
			const roles = Array.isArray(userInfo.role) ? userInfo.role.flat(2) : [];
			this.roleLabel = roleMap[roles[0]] || '管理员';
			this.dark = document.documentElement.classList.contains('dark')
		},
		methods: {
			//个人信息
			handleUser(command) {
				if(command == "uc"){
					this.$router.push({path: '/home/userCenter/index'});
				}
				if(command == "cmd"){
					this.$router.push({path: '/cmd'});
				}
				if(command == "clearCache"){
					this.$confirm('清除缓存会将系统初始化，包括登录状态、主题、语言设置等，是否继续？','提示', {
						type: 'info',
					}).then(() => {
						const loading = this.$loading()
						this.$TOOL.data.clear()
						this.$router.replace({path: '/login'})
						setTimeout(()=>{
							loading.close()
							location.reload()
						},1000)
					}).catch(() => {
						//取消
					})
				}
				if(command == "outLogin"){
					this.$confirm('确认是否退出当前用户？','提示', {
						type: 'warning',
						confirmButtonText: '退出',
						confirmButtonClass: 'el-button--danger'
					}).then(() => {
						this.$router.replace({path: '/login'});
					}).catch(() => {
						//取消退出
					})
				}
			},
			//全屏
			screen(){
				var element = document.documentElement;
				this.$TOOL.screen(element)
			},
			//显示短消息
			showMsg(){
				this.msg = true
			},
			//标记已读
			markRead(){
				this.msgList = []
			},
			//任务
			tasks(){
				this.tasksVisible = true
			},
			//深浅色切换
			toggleDark(){
				this.dark = !this.dark
				if(this.dark){
					document.documentElement.classList.add("dark")
					this.$TOOL.data.set("APP_DARK", true)
				}else{
					document.documentElement.classList.remove("dark")
					this.$TOOL.data.remove("APP_DARK")
				}
			}
		}
	}
</script>

<style scoped>
	.user-bar {display: flex;align-items: center;gap: 4px;height: 100%;}
	.user-bar__icon {position: relative;width: 36px;height: 36px;border: 0;background: transparent;border-radius: 50%;color: var(--el-text-color-secondary);display: flex;align-items: center;justify-content: center;cursor: pointer;transition: background .2s,color .2s;}
	.user-bar__icon:hover {background: var(--el-fill-color-light);color: var(--el-color-primary);}
	.user-bar__icon .el-icon {font-size: 17px;}
	.user-bar__icon :deep(.el-badge__content) {top: 4px;right: 10px;border: 2px solid var(--app-card-bg);}
	.user-bar__divider {width: 1px;height: 22px;background: var(--app-border);margin: 0 8px;}
	.user-card {display: flex;align-items: center;gap: 10px;padding: 4px 8px 4px 4px;border-radius: 12px;cursor: pointer;transition: background .2s;}
	.user-card:hover {background: var(--el-fill-color-light);}
	.user-card__avatar {background: linear-gradient(135deg, #6366f1, #a855f7);color: #fff;font-weight: 600;flex-shrink: 0;}
	.user-card__meta {display: flex;flex-direction: column;line-height: 1.3;min-width: 0;}
	.user-card__meta strong {font-size: 13px;color: var(--el-text-color-primary);font-weight: 600;max-width: 120px;overflow: hidden;text-overflow: ellipsis;white-space: nowrap;}
	.user-card__meta span {font-size: 11px;color: var(--el-text-color-secondary);}
	.user-card__arrow {font-size: 12px;color: var(--el-text-color-secondary);}

	.user-menu {min-width: 180px;}	.user-menu__head {display: flex;flex-direction: column;gap: 2px;padding: 8px 12px 10px;border-bottom: 1px solid var(--app-border);margin-bottom: 6px;}
	.user-menu__head strong {font-size: 13px;color: var(--el-text-color-primary);}
	.user-menu__head span {font-size: 11px;color: var(--el-text-color-secondary);}
	.user-menu :deep(.el-dropdown-menu__item) {gap: 8px;}

	.msg-list li {border-top:1px solid var(--app-border);}
	.msg-list li a {display: flex;padding:20px;}
	.msg-list li a:hover {background: var(--el-color-primary-light-9);}
	.msg-list__icon {width: 40px;margin-right: 15px;}
	.msg-list__main {flex: 1;}
	.msg-list__main h2 {font-size: 15px;font-weight: normal;color: var(--el-text-color-primary);}
	.msg-list__main p {font-size: 12px;color: var(--el-text-color-secondary);line-height: 1.8;margin-top: 5px;}
	.msg-list__time {width: 100px;text-align: right;color: var(--el-text-color-secondary);}

	.dark .msg-list li {border-top:1px solid var(--el-border-color-light);}
	.dark .msg-list li a:hover {background: var(--el-fill-color-light);}

	@media (max-width: 600px) {
		.user-bar__icon {width: 32px;height: 32px;}
		.user-bar__divider {margin: 0 4px;}
		.user-card {padding: 3px;}
		.user-card__meta, .user-card__arrow {display: none;}
	}
</style>
