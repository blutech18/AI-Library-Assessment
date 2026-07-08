<div x-data="memberAiHelper()" x-cloak class="fixed bottom-5 right-5 z-40">
    <div x-show="open"
         x-transition
         class="mb-3 w-[min(360px,calc(100vw-2.5rem))] overflow-hidden rounded-2xl border border-border bg-popover text-popover-foreground shadow-2xl">
        <div class="flex items-center justify-between border-b border-border bg-primary px-4 py-3 text-primary-foreground">
            <div class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/20">
                    <x-icon name="ai-helper" class="h-5 w-5" />
                </span>
                <div>
                    <p class="text-sm font-extrabold leading-tight">AI Library Helper</p>
                    <p class="text-[10px] font-semibold text-white/75">Ask, then jump to the right page</p>
                </div>
            </div>
            <button type="button" @click="open = false" class="rounded-lg p-1.5 text-white/80 transition hover:bg-white/15 hover:text-white" title="Close helper">
                <x-icon name="close" class="h-4 w-4" />
            </button>
        </div>

        <div class="max-h-80 space-y-3 overflow-y-auto bg-background/70 p-4">
            <div x-show="messages.length === 1" class="grid gap-2">
                <template x-for="prompt in prompts" :key="prompt.text">
                    <button type="button"
                            @click="ask(prompt.text)"
                            class="flex items-start gap-3 rounded-xl border border-border bg-card p-3 text-left shadow-sm transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs font-extrabold text-foreground" x-text="prompt.label"></span>
                            <span class="mt-0.5 block text-[11px] font-medium leading-relaxed text-muted-foreground" x-text="prompt.hint"></span>
                        </span>
                    </button>
                </template>
            </div>

            <template x-for="message in messages" :key="message.id">
                <div class="flex" :class="message.role === 'user' ? 'justify-end' : 'justify-start'">
                    <div class="max-w-[86%] rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed shadow-sm"
                         :class="message.role === 'user' ? 'bg-primary text-primary-foreground' : 'border border-border bg-card text-card-foreground'">
                        <p x-text="message.text"></p>
                        <template x-if="message.actions && message.actions.length">
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <template x-for="action in message.actions" :key="action.url">
                                    <a :href="action.url" class="inline-flex min-h-8 items-center rounded-lg bg-primary/10 px-2.5 text-[11px] font-bold text-primary transition hover:bg-primary hover:text-primary-foreground" x-text="action.label"></a>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <div x-show="loading" class="flex justify-start">
                <div class="inline-flex items-center gap-2 rounded-2xl border border-border bg-card px-3.5 py-2.5 text-xs font-semibold text-muted-foreground shadow-sm">
                    <x-icon name="ai-helper" class="h-4 w-4 animate-pulse text-primary" />
                    <span>Finding the right answer...</span>
                </div>
            </div>
        </div>

        <form @submit.prevent="send" class="border-t border-border bg-card p-3">
            <div class="flex gap-2">
                <input type="text"
                       x-model="draft"
                       :disabled="loading"
                       maxlength="500"
                       placeholder="Ask about due dates, reviews, reservations..."
                       class="min-h-11 flex-1 rounded-xl border border-border bg-background px-3 text-sm font-medium text-foreground outline-none transition placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-primary/15">
                <button type="submit"
                        :disabled="loading || !draft.trim()"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-4 text-sm font-bold text-primary-foreground shadow-sm shadow-primary/20 transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50">
                    Send
                </button>
            </div>
            <div class="mt-2 flex flex-wrap gap-1.5">
                <template x-for="prompt in prompts.slice(0, 3)" :key="prompt.text + '-chip'">
                    <button type="button" @click="ask(prompt.text)" class="rounded-lg bg-muted px-2.5 py-1.5 text-[11px] font-bold text-muted-foreground transition hover:bg-accent hover:text-accent-foreground" x-text="prompt.label"></button>
                </template>
            </div>
        </form>
    </div>

    <button type="button"
            @click="open = !open"
            class="ml-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-primary text-primary-foreground shadow-xl shadow-primary/25 ring-1 ring-white/20 transition hover:-translate-y-0.5 hover:shadow-2xl"
            title="AI Library Helper">
        <span class="relative">
            <x-icon name="ai-helper" class="h-6 w-6" />
            <span class="absolute -right-1 -top-1 h-2.5 w-2.5 rounded-full bg-emerald-300 ring-2 ring-primary"></span>
        </span>
    </button>
</div>

<script>
function memberAiHelper() {
    return {
        open: false,
        loading: false,
        draft: '',
        nextId: 2,
        prompts: [
            {
                label: 'Borrowed books',
                hint: 'Ask where to see active books, due dates, and fines.',
                text: 'Where can I see my borrowed books, due dates, and fines?'
            },
            {
                label: 'Reservations',
                hint: 'Ask where to track pending or cancelled requests.',
                text: 'How do I check my reservation requests?'
            },
            {
                label: 'Reviews',
                hint: 'Ask where your ratings and notes are saved.',
                text: 'Where are my book reviews and ratings?'
            },
            {
                label: 'Recommendations',
                hint: 'Ask where to find suggested books.',
                text: 'Where can I get book recommendations?'
            }
        ],
        messages: [
            {
                id: 1,
                role: 'assistant',
                text: 'What do you need help finding?',
                actions: [
                    { label: 'Transactions', url: @js(route('member.history')) },
                    { label: 'Reservations', url: @js(route('reservations.index')) }
                ]
            }
        ],
        ask(text) {
            this.open = true;
            this.draft = text;
            this.send();
        },
        async send() {
            const text = this.draft.trim();
            if (!text || this.loading) return;

            this.messages.push({ id: this.nextId++, role: 'user', text, actions: [] });
            this.draft = '';
            this.loading = true;

            try {
                const res = await fetch(@js(route('member.ai-helper')), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        message: text,
                        page: document.title || window.location.pathname,
                    }),
                });
                const data = await res.json().catch(() => ({}));

                if (!res.ok) {
                    throw new Error(data.message || 'Could not reach helper.');
                }

                this.messages.push({
                    id: this.nextId++,
                    role: 'assistant',
                    text: data.answer || 'I can help you find the right library page.',
                    actions: data.actions || [],
                });
            } catch (error) {
                this.messages.push({
                    id: this.nextId++,
                    role: 'assistant',
                    text: 'I could not connect right now. You can still use the shortcuts below.',
                    actions: [
                        { label: 'Transactions', url: @js(route('member.history')) },
                        { label: 'Recommendations', url: @js(route('recommendations')) }
                    ],
                });
            } finally {
                this.loading = false;
            }
        },
    };
}
</script>
