import {markRaw} from 'vue';
const resultComps = {}
// Vite 无 require.context，改用 import.meta.glob 静态收集当前目录下的 .vue 组件
const files = import.meta.glob('./*.vue', { eager: true })
Object.keys(files).forEach((fileName) => {
	resultComps[fileName.replace(/^\.\/(.*)\.\w+$/, '$1')] = files[fileName].default
})
export default markRaw(resultComps)
