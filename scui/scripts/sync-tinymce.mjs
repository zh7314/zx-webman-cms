// 把 TinyMCE 运行时文件从 node_modules 同步到 public/tinymce。
//
// 编辑器不再被打进 JS 产物，改由浏览器按需加载这些静态文件：
//   tinymce.min.js           编辑器入口
//   themes/models/icons      主题、DOM 模型、图标
//   plugins/*/plugin.min.js  只有在编辑器配置里启用的插件才会被真正请求
//
// skins/ 与 langs/ 已随 public 目录提交，这里不重复同步。
// 由 package.json 的 dev/serve/build 脚本自动调用，无需手动执行。
import { cpSync, existsSync, mkdirSync, statSync } from 'node:fs'
import { dirname, join, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..')
const src = join(root, 'node_modules', 'tinymce')
const dest = join(root, 'public', 'tinymce')

if (!existsSync(src)) {
	console.warn('[sync-tinymce] 未找到 node_modules/tinymce，请先安装依赖')
	process.exit(0)
}

// 只下发压缩后的运行时文件，未压缩源码不进入静态目录
const onlyMinified = (from) => statSync(from).isDirectory() || from.endsWith('.min.js')

mkdirSync(dest, { recursive: true })
for (const entry of ['tinymce.min.js', 'themes', 'models', 'icons', 'plugins']) {
	cpSync(join(src, entry), join(dest, entry), {
		recursive: true,
		force: true,
		filter: onlyMinified
	})
}
console.log('[sync-tinymce] TinyMCE 运行时已同步至 public/tinymce')
