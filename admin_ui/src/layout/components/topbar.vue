<template>
	<div class="adminui-topbar">
		<div class="left-panel">
			<div class="topbar-fold" :title="menuIsCollapse ? '展开菜单' : '收起菜单'" @click="toggleFold">
				<el-icon><el-icon-expand v-if="menuIsCollapse"/><el-icon-fold v-else/></el-icon>
			</div>
			<div class="topbar-brand">
				<img src="/img/logo.png" alt="">
				<span>{{ $CONFIG.APP_NAME }}</span>
			</div>
			<el-breadcrumb separator-icon="el-icon-arrow-right" class="hidden-sm-and-down">
				<transition-group name="breadcrumb">
					<template v-for="item in breadList" :key="item.title" >
						<el-breadcrumb-item v-if="item.path!='/' && !item.meta.hiddenBreadcrumb" :key="item.meta.title"><el-icon class="icon" v-if="item.meta.icon"><component :is="item.meta.icon" /></el-icon>{{item.meta.title}}</el-breadcrumb-item>
					</template>
				</transition-group>
			</el-breadcrumb>
		</div>
		<div class="center-panel">
			<div class="topbar-search hidden-sm-and-down" @click="search">
				<el-icon><el-icon-search /></el-icon>
				<span class="topbar-search__text">搜索菜单、页面</span>
				<kbd>Ctrl K</kbd>
			</div>
		</div>
		<div class="right-panel">
			<slot></slot>
		</div>
	</div>

	<el-dialog v-model="searchVisible" :width="640" title="搜索" center destroy-on-close>
		<search-view @success="searchVisible=false"></search-view>
	</el-dialog>
</template>

<script>
	import searchView from './search.vue'
	import { useGlobalStore } from '@/store'

	export default {
		components: {
			searchView
		},
		data() {
			return {
				breadList: [],
				searchVisible: false
			}
		},
		computed: {
			menuIsCollapse(){
				return useGlobalStore().menuIsCollapse
			}
		},
		created() {
			this.getBreadcrumb();
		},
		mounted() {
			window.addEventListener('keydown', this.onKeydown)
		},
		beforeUnmount() {
			window.removeEventListener('keydown', this.onKeydown)
		},
		watch: {
			$route() {
				this.getBreadcrumb();
			}
		},
		methods: {
			getBreadcrumb(){
				let matched = this.$route.meta.breadcrumb;
				this.breadList = matched;
			},
			toggleFold(){
				useGlobalStore().TOGGLE_menuIsCollapse()
			},
			search(){
				this.searchVisible = true
			},
			onKeydown(e){
				if((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k'){
					e.preventDefault()
					this.searchVisible = true
				}
			}
		}
	}
</script>

<style scoped>
	.el-breadcrumb {margin-left: 0;}
	.el-breadcrumb .el-breadcrumb__inner .icon {font-size: 14px;margin-right: 5px;float: left;}
	.breadcrumb-enter-active,.breadcrumb-leave-active {transition: all 0.3s;}
	.breadcrumb-enter-from,.breadcrumb-leave-active {opacity: 0;transform: translateX(20px);}
	.breadcrumb-leave-active {position: absolute;}
</style>
