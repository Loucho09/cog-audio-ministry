{{-- "Choose song folder" on the Add a song page. CreatePracticeSong::startFolder makes the song, each file is sent on its own, then finishFolder. --}}
@php($songs = \App\Services\PracticeSongs::class)
<div
    style="min-width: 0"
    x-data="{
        busy: false,
        message: '',
        failed: false,
        text: @js(\Illuminate\Support\Arr::only(trans('practice_songs'), ['folder_uploading', 'folder_saving', 'folder_none', 'folder_many', 'folder_max', 'folder_big', 'folder_failed', 'folder_bad', 'folder_limit', 'folder_unsent', 'folder_left', 'folder_unsaved'])),
        fail(message) {
            this.busy = false
            this.failed = true
            this.message = message
        },
        post(url, file, progress) {
            return new Promise((resolve, reject) => {
                const request = new XMLHttpRequest()
                const body = new FormData()
                body.append('file', file, file.name)
                request.open('POST', url)
                request.setRequestHeader('Accept', 'application/json')
                request.setRequestHeader('X-CSRF-TOKEN', @js(csrf_token()))
                request.upload.onprogress = (event) => progress(event.loaded / event.total)
                request.onload = () => (request.status === 200 ? resolve() : reject({ file, code: request.status }))
                request.onerror = () => reject({ file, code: 0 })
                request.send(body)
            })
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

            let started
            try {
                started = await $wire.startFolder([...folders][0].split('/').pop(), files.map((file) => file.name))
            } catch (error) {
                return this.fail(this.text.folder_unsaved.replace(':code', error?.status ?? 0))
            }
            if (started.problem) return this.fail(started.problem)

            const queue = files.map((file, i) => [file, i])
            const worker = async () => {
                while (queue.length) {
                    const [file, i] = queue.shift()
                    const send = () => this.post(started.url, file, (part) => { sent[i] = file.size * part; show() })
                    try {
                        await send()
                    } catch (error) {
                        if (error.code >= 400 && error.code < 500) throw error
                        await new Promise((resolve) => setTimeout(resolve, 2000)) // one more try for a short network or server hiccup
                        await send()
                    }
                }
            }
            const results = await Promise.allSettled([1, 2, 3].map(() => worker().catch((error) => { queue.length = 0; throw error })))
            const problem = results.find((result) => result.status === 'rejected')?.reason
            if (problem) {
                const left = await $wire.cancelFolder().then(() => this.text.folder_unsent, () => this.text.folder_left)
                return this.fail(this.text[{ 413: 'folder_limit', 422: 'folder_bad' }[problem.code] ?? 'folder_failed'].replace(':name', problem.file.name).replace(':code', problem.code) + ' ' + left)
            }

            this.busy = 'save'
            this.message = this.text.folder_saving
            await $wire.finishFolder().catch(() => (window.location = @js(\App\Filament\Resources\PracticeSongs\PracticeSongResource::getUrl('index')))) // every part is stored already
        },
    }"
    x-on:beforeunload.window="busy === 'upload' && $event.preventDefault()"
>
    <x-filament::section :heading="__('practice_songs.folder')" :description="__('practice_songs.folder_hint')">
        <input type="file" webkitdirectory multiple hidden x-ref="folder" x-on:change="pick($el)" />
        <input type="file" accept=".mp3,.m4a,.aac,audio/*" multiple hidden x-ref="files" x-on:change="pick($el)" />
        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem">
            <x-filament::button icon="heroicon-o-folder-open" x-on:click="$refs.folder.click()" x-bind:disabled="busy">
                {{ __('practice_songs.folder_button') }}
            </x-filament::button>
            <x-filament::button outlined icon="heroicon-o-musical-note" x-on:click="$refs.files.click()" x-bind:disabled="busy">
                {{ __('practice_songs.folder_files') }}
            </x-filament::button>
        </div>
        <p role="status" x-show="message" x-text="message" x-bind:style="{ marginTop: '0.75rem', fontWeight: failed ? 600 : 400 }" x-cloak></p>
    </x-filament::section>
</div>
