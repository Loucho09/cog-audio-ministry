{{-- "Choose song folder" on the Add a song page. Sends the folder's audio files, then CreatePracticeSong::addFolder fills the form and saves. --}}
@php($songs = \App\Services\PracticeSongs::class)
<div
    style="min-width: 0"
    x-data="{
        busy: false,
        message: '',
        failed: false,
        text: @js(\Illuminate\Support\Arr::only(trans('practice_songs'), ['folder_uploading', 'folder_saving', 'folder_none', 'folder_many', 'folder_max', 'folder_big', 'folder_failed', 'folder_unsaved'])),
        fail(message) {
            this.busy = false
            this.failed = true
            this.message = message
        },
        async pick(input) {
            const files = [...input.files].filter((file) => /\.(mp3|m4a|aac)$/i.test(file.name) && ! file.name.startsWith('.'))
            input.value = ''
            this.failed = false
            this.message = ''
            const folders = new Set(files.map((file) => file.webkitRelativePath.split('/').slice(0, -1).join('/')))
            const big = files.find((file) => file.size > {{ $songs::MAX_KB * 1024 }})
            if (! files.length) return this.fail(this.text.folder_none)
            if (folders.size > 1) return this.fail(this.text.folder_many)
            if (files.length > {{ $songs::MAX_TRACKS }}) return this.fail(this.text.folder_max.replace(':max', {{ $songs::MAX_TRACKS }}))
            if (big) return this.fail(this.text.folder_big.replace(':name', big.name))

            this.busy = 'upload'
            const total = files.reduce((sum, file) => sum + file.size, 0)
            const sent = files.map(() => 0)
            const show = () => {
                const percent = Math.floor(sent.reduce((sum, bytes) => sum + bytes, 0) * 100 / total)
                this.message = this.text.folder_uploading.replace(':count', files.length).replace(':percent', percent)
            }
            show()
            const send = (file, i) => new Promise((resolve, reject) => $wire.upload('folder.' + i, file, resolve, () => reject(file.name), (event) => {
                sent[i] = file.size * event.detail.progress / 100
                show()
            }, () => reject(file.name)))

            const queue = []
            try {
                await $wire.$set('folder', [])
                queue.push(...files.map((file, i) => [file, i]))
                const worker = async () => {
                    while (queue.length) await send(...queue.shift())
                }
                await Promise.all([worker(), worker(), worker()])
            } catch (name) {
                queue.length = 0
                files.forEach((file, i) => $wire.cancelUpload('folder.' + i))
                return this.fail(this.text.folder_failed.replace(':name', name))
            }

            this.busy = 'save'
            this.message = this.text.folder_saving
            try {
                const problem = await $wire.addFolder([...folders][0].split('/').pop())
                this.fail(problem ?? '')
            } catch {
                this.fail(this.text.folder_unsaved)
            }
        },
    }"
    x-on:beforeunload.window="busy === 'upload' && $event.preventDefault()"
>
    <x-filament::section :heading="__('practice_songs.folder')" :description="__('practice_songs.folder_hint')">
        <input type="file" webkitdirectory multiple hidden x-ref="folder" x-on:change="pick($el)" />
        <x-filament::button icon="heroicon-o-folder-open" x-on:click="$refs.folder.click()" x-bind:disabled="busy">
            {{ __('practice_songs.folder_button') }}
        </x-filament::button>
        <p role="status" x-show="message" x-text="message" x-bind:style="{ marginTop: '0.75rem', fontWeight: failed ? 600 : 400 }" x-cloak></p>
    </x-filament::section>
</div>
