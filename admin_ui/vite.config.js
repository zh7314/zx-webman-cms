import { fileURLToPath, URL } from 'node:url'
import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'
import AutoImport from 'unplugin-auto-import/vite'
import Components from 'unplugin-vue-components/vite'
import { ElementPlusResolver } from 'unplugin-vue-components/resolvers'

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
	const env = loadEnv(mode, process.cwd(), '')

	return {
		// 空 base 打包后不分根目录还是多级目录
		base: './',
		plugins: [
			// 项目内 <img src="img/xxx.png"> 依赖“相对于页面”解析到 public 目录，
			// 关闭 vue 模板的资源 URL 转换以保持原有行为
			vue({ template: { transformAssetUrls: false } }),
			// vue/vue-router/pinia API 与 ElMessage 等自动按需导入
			AutoImport({
				imports: ['vue', 'vue-router', 'pinia'],
				resolvers: [ElementPlusResolver()],
				eslintrc: { enabled: true }
			}),
			// Element Plus 组件按需注册(sc* 组件已在 scui.js 全局注册，故关闭本地扫描)
			Components({
				resolvers: [ElementPlusResolver()],
				dirs: []
			})
		],
		resolve: {
			alias: {
				'@': fileURLToPath(new URL('./src', import.meta.url))
			},
			// 兼容原有省略 .vue 后缀的写法
			extensions: ['.mjs', '.js', '.mts', '.ts', '.jsx', '.tsx', '.json', '.vue']
		},
		// 预构建全部用到的 Element Plus 子路径样式：
		// 按需加载下这些深层依赖若等页面加载时才被发现，会反复触发依赖重新预构建导致模块加载中断
		optimizeDeps: {
			include: [
				'element-plus/es',
				'element-plus/es/components/alert/style/css',
				'element-plus/es/components/aside/style/css',
				'element-plus/es/components/avatar/style/css',
				'element-plus/es/components/badge/style/css',
				'element-plus/es/components/breadcrumb/style/css',
				'element-plus/es/components/breadcrumb-item/style/css',
				'element-plus/es/components/button/style/css',
				'element-plus/es/components/button-group/style/css',
				'element-plus/es/components/card/style/css',
				'element-plus/es/components/cascader/style/css',
				'element-plus/es/components/checkbox/style/css',
				'element-plus/es/components/checkbox-group/style/css',
				'element-plus/es/components/col/style/css',
				'element-plus/es/components/collapse/style/css',
				'element-plus/es/components/collapse-item/style/css',
				'element-plus/es/components/color-picker/style/css',
				'element-plus/es/components/config-provider/style/css',
				'element-plus/es/components/container/style/css',
				'element-plus/es/components/date-picker/style/css',
				'element-plus/es/components/descriptions/style/css',
				'element-plus/es/components/descriptions-item/style/css',
				'element-plus/es/components/dialog/style/css',
				'element-plus/es/components/divider/style/css',
				'element-plus/es/components/drawer/style/css',
				'element-plus/es/components/dropdown/style/css',
				'element-plus/es/components/dropdown-item/style/css',
				'element-plus/es/components/dropdown-menu/style/css',
				'element-plus/es/components/empty/style/css',
				'element-plus/es/components/footer/style/css',
				'element-plus/es/components/form/style/css',
				'element-plus/es/components/form-item/style/css',
				'element-plus/es/components/header/style/css',
				'element-plus/es/components/icon/style/css',
				'element-plus/es/components/image/style/css',
				'element-plus/es/components/input/style/css',
				'element-plus/es/components/input-number/style/css',
				'element-plus/es/components/link/style/css',
				'element-plus/es/components/main/style/css',
				'element-plus/es/components/menu/style/css',
				'element-plus/es/components/menu-item/style/css',
				'element-plus/es/components/menu-item-group/style/css',
				'element-plus/es/components/option/style/css',
				'element-plus/es/components/pagination/style/css',
				'element-plus/es/components/popconfirm/style/css',
				'element-plus/es/components/popover/style/css',
				'element-plus/es/components/progress/style/css',
				'element-plus/es/components/radio/style/css',
				'element-plus/es/components/radio-button/style/css',
				'element-plus/es/components/radio-group/style/css',
				'element-plus/es/components/rate/style/css',
				'element-plus/es/components/result/style/css',
				'element-plus/es/components/row/style/css',
				'element-plus/es/components/scrollbar/style/css',
				'element-plus/es/components/select/style/css',
				'element-plus/es/components/skeleton/style/css',
				'element-plus/es/components/slider/style/css',
				'element-plus/es/components/step/style/css',
				'element-plus/es/components/steps/style/css',
				'element-plus/es/components/sub-menu/style/css',
				'element-plus/es/components/switch/style/css',
				'element-plus/es/components/table/style/css',
				'element-plus/es/components/table-column/style/css',
				'element-plus/es/components/tab-pane/style/css',
				'element-plus/es/components/tabs/style/css',
				'element-plus/es/components/tag/style/css',
				'element-plus/es/components/tooltip/style/css',
				'element-plus/es/components/tree/style/css',
				'element-plus/es/components/upload/style/css',
				'element-plus/es/components/message-box/style/css',
				'element-plus/es/components/notification/style/css',
				'element-plus/es/components/loading/style/css'
			]
		},
		// 保持 VUE_APP_ 前缀的 .env 变量可直接通过 import.meta.env 读取
		envPrefix: ['VUE_APP_', 'VITE_'],
		// vue-i18n esm-bundler 构建所需的特性开关（webpack 由 DefinePlugin 注入，Vite 需显式声明）
		define: {
			__VUE_I18N_FULL_INSTALL__: 'true',
			__VUE_I18N_LEGACY_API__: 'true',
			__INTLIFY_PROD_DEVTOOLS__: 'false'
		},
		server: {
			host: true,
			allowedHosts: true,
			open: false,
			port: Number(env.VUE_APP_PORT) || 9000,
			proxy: env.VUE_APP_PROXY === 'true' ? {
				'/api': {
					target: env.VUE_APP_API_BASEURL,
					changeOrigin: true,
					ws: true,
					rewrite: (p) => p.replace(/^\/api/, '')
				},
				'/upload': {
					target: env.VUE_APP_API_BASEURL,
					changeOrigin: true
				}
			} : undefined
		},
		build: {
			// build 编译后不生成资源 MAP 文件
			sourcemap: false,
			chunkSizeWarningLimit: 1000,
			rollupOptions: {
				output: {
					// 第三方库抽离
					manualChunks(id) {
						if (!id.includes('node_modules')) return
						const p = id.replace(/\\/g, '/')
						// 不要给 @element-plus/icons-vue 单独分组：它只有一个模块(dist/index.js)，
						// 且被应用入口与 element-plus 各组件共同依赖，实测指定独立 chunk 名也不会生成
						// 对应 chunk(会被合并)，图标最终随 element-plus 块一起打包
						if (p.includes('/element-plus/')) return 'element-plus'
						if (p.includes('/echarts/') || p.includes('/zrender/')) return 'echarts'
						if (p.includes('/xgplayer')) return 'xgplayer'
						if (p.includes('/codemirror/')) return 'codemirror'
						// vue 系核心单独成块，避免全部挤入兜底的 modules
						if (p.includes('/vue-draggable-plus/')) return 'vue'
						if (/\/node_modules\/(vue|vue-router|pinia|@vue\/|@vueuse\/)/.test(p)) return 'vue'
						return 'modules'
					}
				}
			}
		},
		css: {
			preprocessorOptions: {
				scss: {
					api: 'modern-compiler',
					silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'legacy-js-api']
				}
			}
		}
	}
})
