/**
 * Envia fotos uma por requisição, em sequência. Cada requisição fica pequena
 * (cabe no limite de upload do PHP) e uma queda de rede no pátio perde só a
 * foto em andamento. As miniaturas aparecem na hora, a partir do arquivo local.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('photoUploader', (property = 'uploads') => ({
        queue: [],
        dragging: false,
        stored: 0,
        failed: 0,

        async send(fileList) {
            const items = Array.from(fileList ?? []).map((file) => ({
                id: `${file.name}-${file.size}-${Math.random()}`,
                file,
                url: URL.createObjectURL(file),
                progress: 0,
            }))

            if (items.length === 0) {
                return
            }

            this.queue.push(...items)

            for (const item of items) {
                const uploaded = await this.sendOne(item)

                if (! uploaded) {
                    this.failed++
                }

                URL.revokeObjectURL(item.url)
                this.queue = this.queue.filter((queued) => queued.id !== item.id)
            }

            if (this.queue.length === 0) {
                this.notify()
            }
        },

        sendOne(item) {
            return new Promise((resolve) => {
                this.$wire.$uploadMultiple(
                    property,
                    [item.file],
                    () => resolve(true),
                    () => resolve(false),
                    (event) => { item.progress = event.detail.progress },
                    () => resolve(false),
                    false,
                )
            })
        },

        notify() {
            if (this.stored > 0) {
                this.$flux.toast({
                    variant: 'success',
                    text: this.stored === 1 ? 'Foto enviada.' : `${this.stored} fotos enviadas.`,
                })
            }

            if (this.failed > 0) {
                this.$flux.toast({
                    variant: 'danger',
                    text: this.failed === 1
                        ? 'Uma foto não pôde ser enviada. Tente de novo.'
                        : `${this.failed} fotos não puderam ser enviadas. Tente de novo.`,
                })
            }

            this.stored = 0
            this.failed = 0
        },
    }))
})

/**
 * Slider de antes e depois: arrastar (mouse ou dedo) ou usar as setas do
 * teclado move a divisória. Na vertical, o toque continua rolando a página.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('beforeAfter', () => ({
        position: 50,
        dragging: false,

        start(event) {
            this.dragging = true
            this.$root.setPointerCapture(event.pointerId)
            this.follow(event)
        },

        follow(event) {
            if (! this.dragging) {
                return
            }

            const box = this.$root.getBoundingClientRect()
            this.position = Math.min(100, Math.max(0, (event.clientX - box.left) / box.width * 100))
        },

        stop() {
            this.dragging = false
        },

        nudge(step) {
            this.position = Math.min(100, Math.max(0, this.position + step))
        },
    }))
})

/**
 * Aplica a nova cor da empresa assim que ela é salva, sem recarregar a página.
 */
window.addEventListener('brand-theme-updated', (event) => {
    const style = document.getElementById('brand-theme')

    if (style) {
        style.textContent = event.detail.css
    }
})
