@extends('layouts.app')

@section('title', $post->title . ' — Nasaari Store')

@push('meta')
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $post->title }}">
    <meta property="og:description" content="{{ $post->excerpt ?? Str::limit(strip_tags($post->body_html), 160) }}">
    <meta property="og:url" content="{{ route('blog.show', $post) }}">
    @if($post->cover_image)
        <meta property="og:image" content="{{ \App\Support\Img::original($post->cover_image) }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
@endpush

@section('content')
@php
    $shareUrl = urlencode(route('blog.show', $post));
    $shareText = urlencode($post->title);
@endphp

@php
    $typeIcon = ['article' => 'fa-pen-nib', 'video' => 'fa-play', 'tip' => 'fa-lightbulb'][$post->type] ?? 'fa-pen-nib';
    $authorName = $post->author->name ?? 'Nasaari Store';
    $hasMedia = $post->video_path || $post->video_embed_url || $post->cover_image;
@endphp

<article class="bg-cream-100">
    {{-- Header: soft gradient band with decorative glows --}}
    <header class="relative overflow-hidden bg-gradient-to-b from-accent-50 via-cream-100 to-cream-100 {{ $hasMedia ? 'pb-40 sm:pb-52' : 'pb-12' }}">
        <div class="pointer-events-none absolute -top-24 -left-24 h-72 w-72 rounded-full bg-accent-200/40 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -top-10 right-0 h-64 w-64 rounded-full bg-cream-300/60 blur-3xl" aria-hidden="true"></div>

        <div class="relative max-w-3xl mx-auto px-4 sm:px-6 pt-10 lg:pt-14 text-center">
            <a href="{{ route('blog.index') }}" class="inline-flex items-center gap-2 rounded-full bg-white/80 px-4 py-2 text-xs font-semibold text-brand-700 shadow-sm ring-1 ring-black/5 backdrop-blur hover:bg-white transition-colors">
                <i class="fas fa-arrow-left text-[10px]"></i> All stories
            </a>

            @unless($post->isPublished())
                <p class="mt-4 inline-block badge bg-amber-50 text-amber-700 border border-amber-100">Draft — only admins can see this</p>
            @endunless

            <p class="mt-8">
                <span class="inline-flex items-center gap-2 rounded-full bg-accent-500/10 px-3.5 py-1.5 text-[11px] font-semibold uppercase tracking-[0.2em] text-accent-700">
                    <i class="fas {{ $typeIcon }}"></i> {{ $post->type_label }}
                </span>
            </p>
            <h1 class="mt-5 text-3xl sm:text-4xl lg:text-[3.25rem] font-semibold leading-[1.25] sm:leading-[1.2] tracking-tight text-brand-900 text-balance">{{ $post->title }}</h1>
            @if($post->excerpt)
                <p class="mt-6 text-lg leading-relaxed text-gray-600 max-w-2xl mx-auto">{{ $post->excerpt }}</p>
            @endif

            <div class="mt-8 flex flex-wrap items-center justify-center gap-x-5 gap-y-3 text-sm text-gray-500">
                <span class="inline-flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-800 text-sm font-semibold text-white ring-4 ring-white">{{ strtoupper(substr($authorName, 0, 1)) }}</span>
                    <span class="font-medium text-brand-900">{{ $authorName }}</span>
                </span>
                @if($post->published_at)
                    <span class="inline-flex items-center gap-1.5"><i class="far fa-calendar text-accent-400"></i> {{ $post->published_at->format('j M Y') }}</span>
                @endif
                @if($post->type !== 'video')
                    <span class="inline-flex items-center gap-1.5"><i class="far fa-clock text-accent-400"></i> {{ $post->reading_time }} min read</span>
                @endif
                <span class="inline-flex items-center gap-1.5"><i class="far fa-eye text-accent-400"></i> {{ number_format($post->views_count) }} {{ Str::plural('view', $post->views_count) }}</span>
            </div>
        </div>
    </header>

    {{-- Media: framed card overlapping the header --}}
    @if($hasMedia)
        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 -mt-32 sm:-mt-44">
            <div class="rounded-[2rem] bg-white p-2 sm:p-3 shadow-2xl shadow-brand-900/10 ring-1 ring-black/5">
                @if($post->video_path)
                    <video controls preload="metadata" class="w-full rounded-[1.5rem] bg-black"
                           @if($post->cover_image) poster="{{ \App\Support\Img::url($post->cover_image, 960) }}" @endif>
                        <source src="{{ \App\Support\Img::original($post->video_path) }}">
                        Your browser does not support video playback.
                    </video>
                @elseif($post->video_embed_url)
                    <div class="relative aspect-video rounded-[1.5rem] overflow-hidden bg-black">
                        <iframe src="{{ $post->video_embed_url }}" title="{{ $post->title }}" class="absolute inset-0 w-full h-full" loading="lazy"
                                frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    </div>
                @else
                    <x-responsive-img :path="$post->cover_image" :alt="$post->title" sizes="(min-width: 1024px) 896px, 92vw" :widths="[480, 720, 960, 1280]" :width="960" :eager="true" class="w-full rounded-[1.5rem] object-cover max-h-[560px]" />
                @endif
            </div>
        </div>
    @endif

    {{-- Body --}}
    @if($post->body)
        <div class="max-w-3xl mx-auto px-4 sm:px-6 mt-10">
            @if($post->type === 'tip')
                <div class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-amber-50 via-white to-accent-50 p-8 sm:p-10 ring-1 ring-amber-100 shadow-xl shadow-amber-500/5">
                    <i class="fas fa-lightbulb pointer-events-none absolute -right-4 -top-4 text-[9rem] text-amber-200/40" aria-hidden="true"></i>
                    <p class="relative flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.2em] text-amber-700 mb-5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-amber-100"><i class="fas fa-lightbulb text-amber-500"></i></span>
                        Quick tip
                    </p>
                    <div class="blog-prose relative text-lg">{!! $post->body_html !!}</div>
                </div>
            @else
                <div class="rounded-[2rem] bg-white px-6 py-8 sm:px-12 sm:py-12 shadow-xl shadow-brand-900/5 ring-1 ring-black/5">
                    <div class="blog-prose {{ $post->type === 'article' ? 'blog-prose--article' : '' }}">{!! $post->body_html !!}</div>
                </div>
            @endif
        </div>
    @endif

    {{-- Shop the look --}}
    <div class="max-w-3xl mx-auto px-4 sm:px-6 mt-10">
        <div class="relative overflow-hidden rounded-[2rem] bg-brand-dark px-7 py-8 sm:px-10 sm:flex sm:items-center sm:justify-between gap-6">
            <div class="pointer-events-none absolute -right-10 -bottom-16 h-48 w-48 rounded-full bg-accent-500/30 blur-3xl" aria-hidden="true"></div>
            <div class="relative">
                <p class="text-[11px] font-semibold uppercase tracking-[0.25em] text-accent-300">Shop the look</p>
                <p class="mt-2 text-xl font-semibold text-white">Find your next favourite hijab</p>
                <p class="mt-1 text-sm text-cream-200/70">Breathable fabrics, soft colours, made for every day.</p>
            </div>
            <a href="{{ route('products.index') }}" class="relative mt-5 sm:mt-0 inline-flex shrink-0 items-center gap-2 rounded-xl bg-accent-500 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-accent-500/30 hover:bg-accent-600 transition-colors">
                Browse the shop <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>
    </div>

    {{-- Like & Share bar --}}
    <div class="max-w-3xl mx-auto px-4 sm:px-6 mt-10">
        <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-white px-5 py-4 shadow-sm ring-1 ring-black/5">
            <button type="button"
                    class="like-btn inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold border transition-all {{ $likedPost ? 'bg-accent-600 text-white border-accent-600' : 'bg-white text-gray-600 border-gray-200 hover:text-accent-600 hover:border-accent-200' }}"
                    data-url="{{ route('blog.like', $post) }}"
                    data-liked="{{ $likedPost ? '1' : '0' }}"
                    data-style="pill">
                <i class="{{ $likedPost ? 'fas' : 'far' }} fa-heart"></i>
                <span class="like-count">{{ $post->likes_count }}</span>
                <span class="hidden sm:inline">{{ Str::plural('Like', $post->likes_count) }}</span>
            </button>

            <a href="#comments" class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold bg-white text-gray-600 border border-gray-200 hover:text-accent-600 hover:border-accent-200 transition-all">
                <i class="far fa-comment"></i> {{ $post->comments_count }}
            </a>

            <div class="flex items-center gap-2 sm:ml-auto">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-400 mr-1">Share</span>
                <a href="https://wa.me/?text={{ $shareText }}%20{{ $shareUrl }}" target="_blank" rel="noopener" class="share-link w-9 h-9 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:text-white hover:bg-[#25D366] hover:border-[#25D366] transition-all" aria-label="Share on WhatsApp"><i class="fab fa-whatsapp"></i></a>
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener" class="share-link w-9 h-9 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:text-white hover:bg-[#1877F2] hover:border-[#1877F2] transition-all" aria-label="Share on Facebook"><i class="fab fa-facebook-f"></i></a>
                <a href="https://twitter.com/intent/tweet?text={{ $shareText }}&url={{ $shareUrl }}" target="_blank" rel="noopener" class="share-link w-9 h-9 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:text-white hover:bg-black hover:border-black transition-all" aria-label="Share on X"><i class="fab fa-x-twitter"></i></a>
                <a href="https://pinterest.com/pin/create/button/?url={{ $shareUrl }}&description={{ $shareText }}" target="_blank" rel="noopener" class="share-link w-9 h-9 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:text-white hover:bg-[#E60023] hover:border-[#E60023] transition-all" aria-label="Share on Pinterest"><i class="fab fa-pinterest-p"></i></a>
                <button type="button" id="copyLinkBtn" class="w-9 h-9 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:text-accent-600 hover:border-accent-200 transition-all" aria-label="Copy link"><i class="fas fa-link"></i></button>
                <button type="button" id="nativeShareBtn" class="hidden w-9 h-9 rounded-full bg-white border border-gray-200 items-center justify-center text-gray-500 hover:text-accent-600 hover:border-accent-200 transition-all" aria-label="More sharing options"><i class="fas fa-share-nodes"></i></button>
            </div>
        </div>
    </div>

    {{-- Comments --}}
    <section id="comments" class="max-w-3xl mx-auto px-4 sm:px-6 pt-10 pb-14">
        <div class="rounded-[2rem] bg-white px-6 py-8 sm:px-10 shadow-sm ring-1 ring-black/5">
        <h2 class="flex items-center gap-3 text-2xl font-semibold text-brand-900">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-accent-50 text-accent-500"><i class="far fa-comments text-lg"></i></span>
            Comments <span class="text-gray-400 font-normal text-xl">({{ $post->comments_count }})</span>
        </h2>

        @auth
            <form action="{{ route('blog.comments.store', $post) }}" method="POST" class="mt-6 flex gap-3">
                @csrf
                <span class="bg-accent-500 flex-shrink-0 w-10 h-10 rounded-xl flex items-center justify-center text-white text-sm font-bold">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </span>
                <div class="flex-1">
                    <textarea name="body" rows="3" required maxlength="2000" placeholder="Share your thoughts..." class="input-field resize-none">{{ old('parent_id') ? '' : old('body') }}</textarea>
                    <div class="mt-2 flex justify-end">
                        <button type="submit" class="btn-brand !py-2.5">Post comment</button>
                    </div>
                </div>
            </form>
        @else
            <div class="mt-6 rounded-2xl bg-cream-100 px-6 py-5 text-sm text-gray-600">
                <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700">Sign in</a>
                or <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:text-brand-700">create an account</a>
                to like, comment and reply.
            </div>
        @endauth

        <div class="mt-8 space-y-6">
            @forelse($comments as $comment)
                @include('blog._comment', ['comment' => $comment])
            @empty
                <p class="rounded-2xl bg-cream-100 px-5 py-6 text-center text-sm text-gray-500">No comments yet. Be the first to share your thoughts!</p>
            @endforelse
        </div>
        </div>
    </section>
</article>

{{-- Related posts --}}
@if($relatedPosts->isNotEmpty())
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <p class="text-[11px] font-semibold uppercase tracking-[0.25em] text-accent-600">Keep reading</p>
        <h2 class="section-heading mt-2 mb-8">More {{ Str::plural(strtolower($post->type_label)) }}</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($relatedPosts as $related)
                @include('blog._card', ['post' => $related])
            @endforeach
        </div>
    </section>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const loginUrl = @json(route('login'));
        const shareUrl = @json(route('blog.share', $post));
        const pageUrl = @json(route('blog.show', $post));
        const pageTitle = @json($post->title);

        const post = (url) => fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        });

        // Likes (post and comments)
        document.querySelectorAll('.like-btn').forEach(btn => {
            btn.addEventListener('click', async () => {
                const res = await post(btn.dataset.url);
                if (res.status === 401) { window.location = loginUrl; return; }
                if (!res.ok) return;

                const { liked, count } = await res.json();
                const icon = btn.querySelector('i');
                btn.dataset.liked = liked ? '1' : '0';
                btn.querySelector('.like-count').textContent = count;
                icon.classList.toggle('fas', liked);
                icon.classList.toggle('far', !liked);

                if (btn.dataset.style === 'pill') {
                    btn.classList.toggle('bg-accent-600', liked);
                    btn.classList.toggle('text-white', liked);
                    btn.classList.toggle('border-accent-600', liked);
                    btn.classList.toggle('bg-white', !liked);
                    btn.classList.toggle('text-gray-600', !liked);
                    btn.classList.toggle('border-gray-200', !liked);
                } else {
                    btn.classList.toggle('text-accent-600', liked);
                    btn.classList.toggle('text-gray-400', !liked);
                }
            });
        });

        // Reply forms
        document.querySelectorAll('.reply-toggle').forEach(btn => {
            btn.addEventListener('click', () => {
                const form = document.getElementById(btn.dataset.target);
                if (!form) return;
                form.classList.remove('hidden');
                const textarea = form.querySelector('textarea');
                if (btn.dataset.mention && !textarea.value) textarea.value = btn.dataset.mention;
                textarea.focus();
            });
        });

        // Sharing
        const recordShare = () => post(shareUrl).catch(() => {});
        document.querySelectorAll('.share-link').forEach(a => a.addEventListener('click', recordShare));

        const copyBtn = document.getElementById('copyLinkBtn');
        copyBtn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(pageUrl);
                copyBtn.innerHTML = '<i class="fas fa-check text-emerald-500"></i>';
                setTimeout(() => copyBtn.innerHTML = '<i class="fas fa-link"></i>', 2000);
                recordShare();
            } catch (e) {
                window.prompt('Copy this link:', pageUrl);
            }
        });

        const nativeBtn = document.getElementById('nativeShareBtn');
        if (navigator.share) {
            nativeBtn.classList.remove('hidden');
            nativeBtn.classList.add('flex');
            nativeBtn.addEventListener('click', async () => {
                try {
                    await navigator.share({ title: pageTitle, url: pageUrl });
                    recordShare();
                } catch (e) { /* user cancelled */ }
            });
        }
    })();
</script>
@endpush
