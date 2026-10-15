/**
 * @description Pinia 状态管理
 * 注意: pinia 实例需在 main.js 中先于 router 安装(router 守卫会在初始导航时访问 store)
 */

import { createPinia } from 'pinia'

export const pinia = createPinia()

export { useGlobalStore } from './modules/global'
export { useViewTagsStore } from './modules/viewTags'
export { useKeepAliveStore } from './modules/keepAlive'
export { useIframeStore } from './modules/iframe'
