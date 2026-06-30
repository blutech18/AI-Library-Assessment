@extends('layouts.app')
@section('title', 'My Recommendations')

@section('content')
<div x-data="recs()" x-init="load()">
    <div class="mb-6 flex items-start gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
            <x-icon name="sparkles" class="h-5 w-5" />
        </span>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-foreground dark:text-slate-100">Recommended For You</h1>
            <p class="text-sm text-muted-foreground">AI picks from our catalog based on your borrow history.</p>
        </div>
    </div>

    <p x-show="message" x-text="message" x-cloak class="mb-4 rounded-xl bg-muted border border-border px-4 py-3 text-sm font-semibold text-slate-700 dark:text-slate-350"></p>

    <div class="grid grid-cols-2 gap-6 md:grid-cols-3 lg:grid-cols-5">
        <template x-for="book in books" :key="book.id">
            <a :href="'/books/' + book.id" class="group block rounded-2xl bg-card text-card-foreground p-4 shadow-sm border border-border hover:border-[#2f54eb]/20 hover:shadow-md transition duration-300">
                <div class="mb-3 flex h-36 items-center justify-center rounded-xl bg-muted text-slate-300 dark:text-foreground/80 overflow-hidden">
                    <x-icon name="book" class="h-10 w-10 text-muted-foreground dark:text-muted-foreground" />
                </div>
                <h3 class="line-clamp-1 font-bold text-foreground dark:text-slate-200 group-hover:text-[#2f54eb] transition duration-200" x-text="book.title"></h3>
                <p class="text-xs text-muted-foreground mt-0.5" x-text="book.author"></p>
                <p class="mt-2 flex items-center gap-1 text-xs font-bold text-amber-500">
                    <x-icon name="star" class="h-3.5 w-3.5 text-amber-400" />
                    <span x-text="(book.avg_rating || 0).toFixed(1)"></span>
                </p>
            </a>
        </template>
    </div>
</div>

<script>
function recs() {
    return {
        books: [], message: '',
        async load() {
            const { status, data } = await api('/recommendations');
            if (status === 202) {
                this.message = 'Generating your recommendations… refresh in a few seconds.';
            } else if (data?.data) {
                this.books = data.data;
                if (!this.books.length) this.message = 'No recommendations yet — borrow some books first!';
            }
        }
    };
}
</script>
@endsection
