<template>
	<el-container class="page-user">
		<el-aside width="264px">
			<div class="uc-profile">
				<div class="uc-avatar">{{ initials }}</div>
				<h2>{{ user.userName || '管理员' }}</h2>
				<p class="uc-role">超级管理员</p>
				<div class="uc-meta">
					<span><el-icon><el-icon-user /></el-icon>ID {{ user.userId || '-' }}</span>
					<span><el-icon><el-icon-calendar /></el-icon>{{ todayText }}</span>
				</div>
			</div>
			<div class="uc-menu-card">
				<el-menu class="menu" :default-active="page">
					<el-menu-item-group v-for="group in menu" :key="group.groupName" :title="group.groupName">
						<el-menu-item v-for="item in group.list" :key="item.component" :index="item.component"
									  @click="openPage">
							<el-icon v-if="item.icon">
								<component :is="item.icon"/>
							</el-icon>
							<template #title>
								<span>{{ item.title }}</span>
							</template>
						</el-menu-item>
					</el-menu-item-group>
				</el-menu>
			</div>
		</el-aside>
		<el-main>
			<Suspense>
				<template #default>
					<component :is="page"/>
				</template>
				<template #fallback>
					<el-skeleton :rows="3"/>
				</template>
			</Suspense>
		</el-main>
	</el-container>
</template>

<script>
import {defineAsyncComponent} from 'vue'

export default {
	name: 'userCenter',
	components: {
		account: defineAsyncComponent(() => import('./user/account')),
		password: defineAsyncComponent(() => import('./user/password'))
	},
	mounted() {
		this.getUserInfo()
	},
	data() {
		return {
			menu: [
				{
					groupName: "基本设置",
					list: [
						{
							icon: "el-icon-postcard",
							title: "账号信息",
							component: "account"
						},
						{
							icon: "el-icon-lock",
							title: "密码",
							component: "password"
						}
					]
				}
			],
			user: {
				userName: "Sakuya"
			},
			page: "account"
		}
	},
	computed: {
		initials() {
			return String(this.user.userName || '管').slice(0, 1).toUpperCase()
		},
		todayText() {
			const d = new Date()
			return `${d.getMonth() + 1}月${d.getDate()}日`
		}
	},
	methods: {
		openPage(item) {
			this.page = item.index
		},
		async getUserInfo() {
			var userInfo = this.$TOOL.data.get("USER_INFO")
			this.user = userInfo || {}
		}
	}
}
</script>
