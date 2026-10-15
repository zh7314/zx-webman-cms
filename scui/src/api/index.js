/**
 * @description 自动import导入所有 api 模块
 */

// Vite 无 require.context，改用 import.meta.glob 静态收集
const files = import.meta.glob('./model/*.js', { eager: true })
const modules = {}
Object.keys(files).forEach((key) => {
	modules[key.replace(/^\.\/model\//, '').replace(/\.js$/, '')] = files[key].default
})

export default modules
