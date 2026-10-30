import { createApp } from 'vue'
import { ElMessage, ElMessageBox, ElNotification, ElLoading } from 'element-plus'
import 'element-plus/theme-chalk/display.css'
// 反馈类组件与 loading 的样式(代码中存在显式 import ElMessage/ElMessageBox 的写法，不经 resolver 自动注入，需全局引入)
import 'element-plus/es/components/message/style/css'
import 'element-plus/es/components/message-box/style/css'
import 'element-plus/es/components/notification/style/css'
import 'element-plus/es/components/loading/style/css'

import { pinia } from './store'
import scui from './scui'
import i18n from './locales'
import router from './router'
import App from './App.vue'

// 图片加载失败兜底：全局把加载失败的 <img> 替换为默认占位图
document.addEventListener('error', (e) => {
	const el = e.target
	if (!(el instanceof HTMLImageElement) || el.dataset.imgFallback) return
	el.dataset.imgFallback = '1'
	el.src = '/img/no-image.svg'
	// Element Plus(el-image/el-avatar)在自身 error 回调里会隐藏 img 转显图标，
	// 捕获阶段截断其默认处理，保证仍展示占位图
	if (el.closest('.el-image, .el-avatar')) e.stopImmediatePropagation()
}, true)

const app = createApp(App);

//pinia 必须先于 router 安装(router 守卫会在初始导航时访问 store)
app.use(pinia);
app.use(router);

//Element Plus 组件按需加载(unplugin-vue-components)，此处补齐 v-loading 指令与全局属性
app.use(ElLoading);
app.config.globalProperties.$message = ElMessage;
app.config.globalProperties.$msgbox = ElMessageBox;
app.config.globalProperties.$alert = ElMessageBox.alert;
app.config.globalProperties.$confirm = ElMessageBox.confirm;
app.config.globalProperties.$prompt = ElMessageBox.prompt;
app.config.globalProperties.$notify = ElNotification;

app.use(i18n);
app.use(scui);

//挂载app
app.mount('#app');
