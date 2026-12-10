<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue'
import { onContentUpdated, useData } from 'vitepress'

const dialog = ref(null)
const source = ref('')
const description = ref('')
const { lang } = useData()
const spanish = computed(() => lang.value === 'es')
const closeLabel = computed(() => spanish.value ? 'Cerrar imagen ampliada' : 'Close enlarged image')
const selector = '.VPDoc .vp-doc img, .VPHome .vp-doc img'
let thumbnail = null
let pressedOutside = false

function prepareImages() {
    for (const image of document.querySelectorAll(selector)) {
        if (image.closest('a, button') || !image.alt.trim()) continue
        image.classList.add('docs-image-zoom')
        image.tabIndex = 0
        image.setAttribute('role', 'button')
        image.setAttribute('aria-haspopup', 'dialog')
        image.setAttribute('aria-label', `${spanish.value ? 'Ampliar imagen' : 'Enlarge image'}: ${image.alt}`)
    }
}

async function openImage(event) {
    const image = event.target.closest?.('img.docs-image-zoom')
    if (!image || source.value) return
    if (event.type === 'keydown') {
        if (!['Enter', ' '].includes(event.key) || event.repeat) return
        event.preventDefault()
    }
    thumbnail = image
    source.value = image.currentSrc || image.src
    description.value = image.alt
    pressedOutside = false
    await nextTick()
    if (image.isConnected) dialog.value?.showModal()
    else restoreFocus()
}

function closeImage() {
    if (dialog.value.open) dialog.value.close()
}

function restoreFocus() {
    thumbnail?.focus({ preventScroll: true })
    thumbnail = null
    source.value = ''
}

onMounted(() => {
    prepareImages()
    document.addEventListener('click', openImage)
    document.addEventListener('keydown', openImage)
})

onContentUpdated(() => {
    closeImage()
    prepareImages()
})

onUnmounted(() => {
    document.removeEventListener('click', openImage)
    document.removeEventListener('keydown', openImage)
})
</script>

<template>
    <dialog
        ref="dialog"
        class="docs-image-viewer"
        :aria-label="description"
        @close="restoreFocus"
        @pointerdown="pressedOutside = $event.target === dialog"
        @click.self="pressedOutside && closeImage()"
    >
        <button v-if="source" type="button" class="docs-image-full" :aria-label="closeLabel" @click="closeImage">
            <img :src="source" :alt="description">
        </button>
        <button type="button" class="docs-image-close" :aria-label="closeLabel" autofocus @click="closeImage">
            <span aria-hidden="true">×</span>
        </button>
    </dialog>
</template>
