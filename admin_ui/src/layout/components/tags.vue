<template>
	<div class="adminui-tags" :class="{'is-expanded': expanded}">
		<ul ref="tags">
			<li v-for="tag in tagList" v-bind:key="tag" :class="[isActive(tag)?'active':'',tag.meta.affix?'affix':'' ]" @contextmenu.prevent="openContextMenu($event, tag)">
				<router-link :to="tag">
				<el-icon v-if="tag.meta && tag.meta.icon" class="tag-icon"><component :is="tag.meta.icon" /></el-icon>
				<span>{{ tag.meta.title }}</span>
				<el-icon v-if="!tag.meta.affix" class="tag-close" @click.prevent.stop='closeSelectedTag(tag)'><el-icon-close/></el-icon>
				</router-link>
			</li>
		</ul>
		<button v-if="expanded || showToggle" type="button" class="tags-toggle" :class="{'is-collapsed': !expanded}" :title="expanded ? '收起标签' : '展开全部标签'" @click="toggleExpand">
			<el-icon><el-icon-arrow-up v-if="expanded"/><el-icon-arrow-down v-else/></el-icon>
		</button>
	</div>

	<transition name="el-zoom-in-top">
		<ul v-if="contextMenuVisible" :style="{left:left+'px',top:top+'px'}" class="contextmenu" id="contextmenu">
			<li @click="refreshTab()"><el-icon><el-icon-refresh/></el-icon>刷新</li>
			<hr>
			<li @click="closeTabs()" :class="contextMenuItem.meta.affix?'disabled':''"><el-icon><el-icon-close/></el-icon>关闭标签</li>
			<li @click="closeOtherTabs()"><el-icon><el-icon-folder-delete/></el-icon>关闭其他标签</li>
			<hr>
			<li @click="maximize()"><el-icon><el-icon-full-screen/></el-icon>最大化</li>
			<li @click="openWindow()"><el-icon><el-icon-copy-document/></el-icon>在新的窗口中打开</li>
		</ul>
	</transition>
</template>

<script>
	import Sortable from 'sortablejs'
	import { useViewTagsStore, useKeepAliveStore, useIframeStore } from '@/store'

	export default {
		name: "tags",
		data() {
			return {
				contextMenuVisible: false,
				contextMenuItem: null,
				left: 0,
				top: 0,
				tagList: useViewTagsStore().viewTags,
				//标签数量上限：超过后自动关闭最早打开的标签，避免 keep-alive 缓存无限增长
				maxTags: 12,
				expanded: false,
				showToggle: false
			}
		},
		props: {},
		watch: {
			$route(e) {
				this.addViewTags(e);
				this.$nextTick(() => {
					this.trimTags()
					this.updateToggle()
					if(!this.expanded){
						this.scrollToActive()
					}
				})
			},
			contextMenuVisible(value) {
				const cm = (e) => {
					const sp = document.getElementById("contextmenu");
					if (sp && !sp.contains(e.target)) {
						this.closeMenu()
					}
				}
				if (value) {
					document.body.addEventListener('click', e => cm(e))
				} else {
					document.body.removeEventListener('click', e => cm(e))
				}
			}
		},
		created() {
			var menu = this.$router.sc_getMenu()
			var dashboardRoute = this.treeFind(menu, node => node.path==this.$CONFIG.DASHBOARD_URL)
			if(dashboardRoute){
				dashboardRoute.fullPath = dashboardRoute.path
				this.addViewTags(dashboardRoute)
				this.addViewTags(this.$route)
			}
		},
		mounted() {
			this.tagDrop();
			this.scrollInit();
			this.updateToggle();
		},
		beforeUnmount() {
			if (this.$refs.tags && this._onWheel) {
				this.$refs.tags.removeEventListener('wheel', this._onWheel)
			}
			if (this._onResize) {
				window.removeEventListener('resize', this._onResize)
			}
		},
		methods: {
			//查找树
			treeFind(tree, func){
				for (const data of tree) {
					if (func(data)) return data
					if (data.children) {
						const res = this.treeFind(data.children, func)
						if (res) return res
					}
				}
				return null
			},
			//标签拖拽排序
			tagDrop(){
				const target = this.$refs.tags
				Sortable.create(target, {
					draggable: 'li',
					animation: 300
				})
			},
			//增加tag
			addViewTags(route) {
				if(route.name && !route.meta.fullpage){
					useViewTagsStore().pushViewTags(route)
					useKeepAliveStore().pushKeepLive(route.name)
				}
			},
			//高亮tag
			isActive(route) {
				return route.fullPath === this.$route.fullPath
			},
			//关闭tag
			closeSelectedTag(tag, autoPushLatestView=true) {
				const nowTagIndex = this.tagList.findIndex(item => item.fullPath == tag.fullPath)
				useViewTagsStore().removeViewTags(tag)
				useIframeStore().removeIframeList(tag)
				useKeepAliveStore().removeKeepLive(tag.name)
				if (autoPushLatestView && this.isActive(tag)) {
					const leftView = this.tagList[nowTagIndex - 1]
					if (leftView) {
						this.$router.push(leftView)
					} else {
						this.$router.push('/')
					}
				}
				this.$nextTick(() => this.updateToggle())
			},
			//tag右键
			openContextMenu(e, tag){
				this.contextMenuItem = tag;
				this.contextMenuVisible = true;
				this.left = e.clientX + 1;
				this.top = e.clientY + 1;

				//FIX 右键菜单边缘化位置处理
				this.$nextTick(() => {
					let sp = document.getElementById("contextmenu");
					if(document.body.offsetWidth - e.clientX < sp.offsetWidth){
						this.left = document.body.offsetWidth - sp.offsetWidth + 1;
						this.top = e.clientY + 1;
					}
				})
			},
			//关闭右键菜单
			closeMenu() {
				this.contextMenuItem = null;
				this.contextMenuVisible = false
			},
			//TAB 刷新
			refreshTab() {
				this.contextMenuVisible = false
				const nowTag = this.contextMenuItem;
				//判断是否当前路由，否的话跳转
				if (this.$route.fullPath !== nowTag.fullPath) {
					this.$router.push({
						path: nowTag.fullPath,
						query: nowTag.query
					})
				}
				
				useIframeStore().refreshIframe(nowTag)
				setTimeout(() => {
					useKeepAliveStore().removeKeepLive(nowTag.name)
					useKeepAliveStore().setRouteShow(false)
					this.$nextTick(() => {
						useKeepAliveStore().pushKeepLive(nowTag.name)
						useKeepAliveStore().setRouteShow(true)
					})
				}, 0);
			},
			//TAB 关闭
			closeTabs(){
				var nowTag = this.contextMenuItem;
				if(!nowTag.meta.affix){
					this.closeSelectedTag(nowTag)
					this.contextMenuVisible = false
				}
			},
			//TAB 关闭其他
			closeOtherTabs(){
				var nowTag = this.contextMenuItem;
				//判断是否当前路由，否的话跳转
				if(this.$route.fullPath != nowTag.fullPath){
					this.$router.push({
						path: nowTag.fullPath,
						query: nowTag.query
					})
				}
				var tags = [...this.tagList];
				tags.forEach(tag => {
					if(tag.meta&&tag.meta.affix || nowTag.fullPath==tag.fullPath){
						return true
					}else{
						this.closeSelectedTag(tag, false)
					}
				})
				this.contextMenuVisible = false
			},
			//TAB 最大化
			maximize(){
				var nowTag = this.contextMenuItem;
				this.contextMenuVisible = false
				//判断是否当前路由，否的话跳转
				if(this.$route.fullPath != nowTag.fullPath){
					this.$router.push({
						path: nowTag.fullPath,
						query: nowTag.query
					})
				}
				document.getElementById('app').classList.add('main-maximize')
			},
			//新窗口打开
			openWindow(){
				var nowTag = this.contextMenuItem;
				var url = nowTag.href || '/';
				if(!nowTag.meta.affix){
					this.closeSelectedTag(nowTag)
				}
				window.open(url);
				this.contextMenuVisible = false
			},
			//超过上限时自动关闭最早打开的普通标签，并同步释放 keep-alive 缓存
			trimTags(){
				if(this.tagList.length <= this.maxTags){
					return
				}
				let removed = 0
				for (const tag of [...this.tagList]) {
					if(this.tagList.length <= this.maxTags){
						break
					}
					if(!tag.meta || tag.meta.affix || tag.fullPath === this.$route.fullPath || tag.fullPath === this.$CONFIG.DASHBOARD_URL){
						continue
					}
					this.closeSelectedTag(tag, false)
					removed++
				}
				if(removed > 0){
					this.$message({
						type: 'info',
						message: `标签最多保留 ${this.maxTags} 个，已自动关闭 ${removed} 个最早打开的标签`,
						grouping: true
					})
				}
			},
			//展开/收起标签栏
			toggleExpand(){
				this.expanded = !this.expanded
				this.$nextTick(() => {
					this.updateToggle()
					if(this.expanded){
						this.$refs.tags.scrollLeft = 0
					}else{
						this.scrollToActive()
					}
				})
			},
			//单排时内容溢出才显示展开箭头
			updateToggle(){
				const container = this.$refs.tags
				if(!container){
					return
				}
				this.showToggle = this.expanded || container.scrollWidth > container.clientWidth + 1
			},
			//将当前标签滚动到可视范围内（仅横向滚动，避免页面跳动）
			scrollToActive(){
				const container = this.$refs.tags
				if(!container || this.expanded){
					return
				}
				const active = container.querySelector(".active")
				if(!active){
					return
				}
				const cRect = container.getBoundingClientRect()
				const aRect = active.getBoundingClientRect()
				if(aRect.left < cRect.left){
					container.scrollLeft -= cRect.left - aRect.left + 16
				}else if(aRect.right > cRect.right){
					container.scrollLeft += aRect.right - cRect.right + 16
				}
			},
			//单排时支持滚轮横向滚动
			scrollInit(){
				const scrollDiv = this.$refs.tags
				this._onWheel = (event) => {
					if(this.expanded || scrollDiv.scrollWidth <= scrollDiv.clientWidth){
						return
					}
					const delta = event.deltaY || event.wheelDelta || -event.detail
					if(!delta){
						return
					}
					scrollDiv.scrollLeft += delta > 0 ? 80 : -80
					event.preventDefault()
				}
				scrollDiv.addEventListener('wheel', this._onWheel, {passive: false})
				this._onResize = () => {
					this.updateToggle()
					this.scrollToActive()
				}
				window.addEventListener('resize', this._onResize)
			}
		}
	}
</script>

<style>
	.contextmenu {
		position: fixed;
		width: 200px;
		margin:0;
		border-radius: 0px;
		background: var(--el-bg-color-overlay);
		border: 1px solid var(--el-border-color-light);
		box-shadow: 0 2px 12px 0 rgba(0,0,0,.1);
		z-index: 3000;
		list-style-type: none;
		padding: 10px 0;
	}
	.contextmenu hr {
		margin:5px 0;
		border: none;
		height: 1px;
		font-size: 0px;
		background-color: var(--el-border-color-light);
	}
	.contextmenu li {
		display: flex;
		align-items: center;
		margin:0;
		cursor: pointer;
		line-height: 30px;
		padding: 0 17px;
		color: #606266;
	}
	.contextmenu li i {
		font-size: 14px;
		margin-right: 10px;
	}
	.contextmenu li:hover {
		background-color: #ecf5ff;
		color: #66b1ff;
	}
	.contextmenu li.disabled {
		cursor: not-allowed;
		color: #bbb;
		background: transparent;
	}

	.tags-tip {padding:5px;}
	.tags-tip p {margin-bottom: 10px;}

	.dark .contextmenu li {color: var(--el-text-color-primary);}

</style>
