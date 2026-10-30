import js from '@eslint/js'
import pluginVue from 'eslint-plugin-vue'
import globals from 'globals'
import prettierConfig from 'eslint-config-prettier'
import { readFileSync, existsSync } from 'node:fs'

// unplugin-auto-import 生成的全局变量清单(vite 启动/构建时自动生成)
let autoImportGlobals = {}
const autoImportFile = new URL('./.eslintrc-auto-import.json', import.meta.url)
if (existsSync(autoImportFile)) {
	autoImportGlobals = JSON.parse(readFileSync(autoImportFile, 'utf-8')).globals || {}
}

export default [
	{
		ignores: ['dist/**', 'node_modules/**']
	},
	js.configs.recommended,
	prettierConfig,
	...pluginVue.configs['flat/essential'],
	{
		languageOptions: {
			ecmaVersion: 'latest',
			sourceType: 'module',
			globals: {
				...globals.browser,
				...globals.node,
				APP_CONFIG: 'readonly',
				...autoImportGlobals
			}
		},
		rules: {
			//项目使用 tab 缩进且格式检查交给 Prettier
			indent: 'off',
			'no-tabs': 'off',
			'no-mixed-spaces-and-tabs': 'off',
			'vue/no-unused-components': 'off',
			'vue/multi-word-component-names': 'off'
		}
	}
]
