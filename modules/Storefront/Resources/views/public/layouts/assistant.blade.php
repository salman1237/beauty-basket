@if (\Modules\Storefront\Assistant\Assistant::enabled())
    <div
        class="bb-assistant"
        x-data="{
            open: false, busy: false, q: '', log: [],
            async ask() {
                const question = this.q.trim();
                if (question.length < 2 || this.busy) return;
                this.log.push({ who: 'me', text: question, products: [] });
                this.q = ''; this.busy = true;
                try {
                    const r = await fetch('{{ route('assistant.ask') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': FleetCart.csrfToken },
                        body: JSON.stringify({ question }),
                    });
                    const d = r.ok ? await r.json() : { answer: '{{ trans('storefront::assistant.error') }}', products: [] };
                    this.log.push({ who: 'bot', text: d.answer, products: d.products || [] });
                } catch (e) {
                    this.log.push({ who: 'bot', text: '{{ trans('storefront::assistant.error') }}', products: [] });
                }
                this.busy = false;
            }
        }"
    >
        <button type="button" class="bb-assistant-fab" @click="open = !open" aria-label="{{ trans('storefront::assistant.title') }}">
            <i class="las la-comments"></i>
        </button>

        <div class="bb-assistant-panel" x-cloak x-show="open" role="dialog" aria-label="{{ trans('storefront::assistant.title') }}">
            <h4>{{ trans('storefront::assistant.title') }}</h4>
            <p class="bb-assistant-note">{{ trans('storefront::assistant.privacy') }}</p>

            <div class="bb-assistant-log">
                <template x-for="(m, i) in log" :key="i">
                    <div :class="'bb-msg bb-msg-' + m.who">
                        <p x-text="m.text"></p>
                        <ul x-show="m.products.length">
                            <template x-for="p in m.products" :key="p.url">
                                <li><a :href="p.url" x-text="p.name + ' · ' + p.price"></a></li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>

            <form @submit.prevent="ask">
                <input type="text" x-model="q" maxlength="300" class="form-control" placeholder="{{ trans('storefront::assistant.placeholder') }}">
                <button type="submit" class="btn btn-primary" :disabled="busy">{{ trans('storefront::assistant.send') }}</button>
            </form>
        </div>
    </div>
@endif
