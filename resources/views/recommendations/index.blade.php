@extends('layouts.app')
@section('title', 'My Recommendations')

@section('content')
<div x-data="recs()" x-init="load()">
    <h1 class="mb-2 text-2xl font-bold">Recommended For You</h1>
    <p class="mb-6 text-sm text-slate-500">AI picks from our catalog based on your borrow history.</p>

    <p x-show="message" x-text="message" x-cloak class="mb-4 rounded bg-slate-100 px-3 py-2 text-sm"></p>

    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-5">
        <template x-for="book in books" :key="book.id">
            <a :href="'/books/' + book.id" class="rounded-xl bg-white p-4 shadow hover:shadow-md">
                <div class="mb-3 flex h-32 items-center justify-center rounded-lg bg-slate-100 text-slate-300">
                    <x-icon name="book" class="h-9 w-9" />
                </div>
                <h3 class="line-clamp-2 font-semibold" x-text="book.title"></h3>
                <p class="text-sm text-slate-500" x-text="book.author"></p>
                <p class="mt-1 flex items-center gap-1 text-xs text-amber-500">
                    <x-icon name="star" class="h-3.5 w-3.5 text-amber-400" />
                    <span x-text="(book.avg_rating || 0)"></span>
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
