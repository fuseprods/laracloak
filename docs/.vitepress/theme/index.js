import DefaultTheme from 'vitepress/theme'
import { h } from 'vue'
import ImageViewer from './ImageViewer.vue'
import './style.css'

export default {
    extends: DefaultTheme,
    Layout: () => h(DefaultTheme.Layout, null, {
        'layout-bottom': () => h(ImageViewer),
    }),
}
