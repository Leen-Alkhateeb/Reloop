@extends('layouts.app')
@section('title', __('ui.community'))
@section('content')
@php($canInteract = auth()->check() && auth()->user()->role === 'user')
<main class="reviews-community mx-auto max-w-7xl px-4 py-8 lg:px-6 lg:py-12">
    <header class="reviews-community-hero">
        <div>
            <span class="reviews-community-eyebrow"><span class="material-symbols-outlined" aria-hidden="true">forum</span> RELOOP / {{ __('ui.community') }}</span>
            <h1>{{ __('ui.community_ratings_title') }}</h1>
            <p>{{ __('ui.community_ratings_intro') }}</p>
        </div>
        <a class="reviews-inbox-link" href="{{ $canInteract ? route('user.conversations') : route('login') }}"><span class="material-symbols-outlined" aria-hidden="true">chat</span>{{ __('ui.messages') }}@if($canInteract)<span>{{ $conversations->count() }}</span>@endif</a>
        <div class="reviews-hero-count"><strong><x-count-up :value="$posts->total()" /></strong><span>{{ __('ui.service_reviews') }}</span></div>
    </header>

    @if(session('status'))<div role="status" class="reviews-flash">{{ session('status') }}</div>@endif
    @if($errors->any())<div role="alert" class="reviews-flash is-error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    @if($canInteract)
        <details class="reviews-compose">
            <summary><span class="material-symbols-outlined" aria-hidden="true">rate_review</span>{{ __('ui.publish_service_review') }}<span class="material-symbols-outlined reviews-compose-arrow" aria-hidden="true">expand_more</span></summary>
            <form method="POST" action="{{ route('user.community.posts.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="reviews-compose-fields">
                    <label>{{ __('ui.review_service') }}<select name="service" required><option value="">{{ __('ui.choose_service') }}</option>@foreach(['inspection','marketplace','dropoff','rewards'] as $service)<option value="{{ $service }}" @selected(old('service') === $service)>{{ __('ui.service_'.$service) }}</option>@endforeach</select></label>
                    <label>{{ __('ui.review_rating') }}<select name="rating" required><option value="">{{ __('ui.choose_rating') }}</option>@for($rating=5;$rating>=1;$rating--)<option value="{{ $rating }}" @selected((int)old('rating') === $rating)>{{ $rating }} / 5</option>@endfor</select></label>
                    @if($reviewProducts->isNotEmpty())<label>{{ __('ui.device_name') }}<select name="product_id"><option value="">—</option>@foreach($reviewProducts as $reviewProduct)<option value="{{ $reviewProduct->id }}" @selected((int)old('product_id')===$reviewProduct->id)>{{ $reviewProduct->localized_name }}</option>@endforeach</select></label>@endif
                </div>
                <label class="reviews-compose-text"><span class="sr-only">{{ __('ui.share_service_review') }}</span><textarea name="body" rows="3" maxlength="2000" required placeholder="{{ __('ui.share_service_review') }}">{{ old('body') }}</textarea></label>
                <label class="reviews-compose-photo">
                    <span class="material-symbols-outlined" aria-hidden="true">add_photo_alternate</span>
                    <span>{{ __('ui.add_review_photo') }}</span>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-review-photo-input>
                </label>
                <p class="reviews-compose-photo-help" data-review-photo-feedback>{{ __('ui.review_photo_help') }}</p>
                <div class="reviews-compose-photo-preview" data-review-photo-preview hidden></div>
                <button type="submit"><span class="material-symbols-outlined" aria-hidden="true">send</span>{{ __('ui.publish_service_review') }}</button>
            </form>
        </details>
    @endif

    <section class="reviews-wall" aria-labelledby="reviews-wall-title">
        <div class="reviews-wall-heading"><div><span>{{ __('ui.community_feed') }}</span><h2 id="reviews-wall-title">{{ __('ui.service_reviews') }}</h2></div><span>{{ $posts->firstItem() ?? 0 }}–{{ $posts->lastItem() ?? 0 }} / {{ $posts->total() }}</span></div>
        <div class="reviews-card-grid" data-lazy-list="community-reviews" aria-busy="false">
            @forelse($posts as $post)
                @php($friendship = $friendshipStatuses->get($post->user_id))
                <article class="review-tile" id="post-{{ $post->id }}">
                            <a class="review-tile-product" href="{{ $post->product ? route('marketplace.product',$post->product) : route('community.member',$post->user) }}">
                        @if($post->image_path)<img src="{{ filter_var($post->image_path, FILTER_VALIDATE_URL) ? $post->image_path : (str_starts_with($post->image_path, 'images/') ? asset($post->image_path) : asset('storage/'.$post->image_path)) }}" alt="{{ $post->localized_body }}" decoding="async">@elseif($post->product?->primaryImage)<img src="{{ $post->product->primaryImage->url }}" alt="{{ $post->product->localized_name }}" decoding="async">@else<div class="review-product-placeholder"><span class="material-symbols-outlined" aria-hidden="true">devices</span></div>@endif
                        <span class="review-product-label"><small>{{ $post->product?->category?->localized_name ?? __('ui.marketplace') }}</small><strong>{{ $post->product?->localized_name ?? __('ui.community') }}</strong></span>
                        <span class="review-product-arrow material-symbols-outlined" aria-hidden="true">arrow_outward</span>
                    </a>
                    <div class="review-tile-body">
                        <div class="review-author-row">
                            <x-user-avatar :user="$post->user" size="h-11 w-11" />
                            <div class="review-author-copy"><a href="{{ route('community.member',$post->user) }}">{{ $post->user->display_name }}</a><time>{{ $post->created_at->diffForHumans() }}</time></div>
                            <span class="review-service-tag">{{ __('ui.service_'.$post->service) }}</span>
                        </div>
                        <div class="review-rating-row"><span class="review-stars" role="img" aria-label="{{ __('ui.rating_out_of', ['rating' => $post->rating]) }}">@for($star=1;$star<=5;$star++)<span class="{{ $star <= $post->rating ? 'is-filled' : '' }}" aria-hidden="true">★</span>@endfor</span><strong>{{ $post->rating }}.0</strong></div>
                        <p class="review-tile-quote">{{ $post->localized_body }}</p>
                        <footer class="review-tile-actions">
                            <a href="{{ route('community.member',$post->user) }}" class="review-profile-link">{{ __('ui.member') }} <span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a>
                            @if($canInteract && auth()->id() !== $post->user_id)
                                @if($friendship?->status === 'accepted')<a class="review-friend-action is-friend" href="{{ route('user.community.contact',$post->user) }}"><span class="material-symbols-outlined" aria-hidden="true">chat</span>{{ __('ui.start_chat') }}</a>
                                @elseif($friendship?->status === 'pending')<span class="review-friend-state">{{ $friendship->requester_id === auth()->id() ? __('ui.friend_request_sent') : __('ui.friend_request_pending') }}</span><a class="review-friend-action is-friend" href="{{ route('user.community.contact',$post->user) }}"><span class="material-symbols-outlined" aria-hidden="true">chat</span>{{ __('ui.start_chat') }}</a>
                                @else<form method="POST" action="{{ route('user.friends.store') }}">@csrf<input type="hidden" name="recipient_id" value="{{ $post->user_id }}"><button class="review-friend-action" type="submit"><span class="material-symbols-outlined" aria-hidden="true">person_add</span>{{ __('ui.add_friend') }}</button></form>@endif
                            @endif
                        </footer>
                        @if($post->comments_count > 0 || $canInteract)
                            <details class="review-comments"><summary><span class="material-symbols-outlined" aria-hidden="true">chat_bubble</span><span data-comment-count>{{ __('ui.comments', ['count' => $post->comments_count]) }}</span><span class="material-symbols-outlined" aria-hidden="true">expand_more</span></summary>
                                @foreach($post->comments as $comment)<div class="review-comment-row"><x-user-avatar :user="$comment->user" size="h-8 w-8" text-size="text-xs" /><div><a href="{{ route('community.member',$comment->user) }}">{{ $comment->user->display_name }}</a><p>{{ $comment->body }}</p></div></div>@endforeach
                                @if($canInteract)<form method="POST" action="{{ route('user.community.comments.store',$post) }}" class="review-comment-form" data-community-comment-form>@csrf<input name="body" maxlength="1000" required placeholder="{{ __('ui.comment_placeholder') }}"><button type="submit" aria-label="{{ __('ui.send') }}"><span class="material-symbols-outlined" aria-hidden="true">send</span></button><span class="hidden basis-full text-xs text-red-700" data-comment-feedback role="status" aria-live="polite"></span></form>@endif
                            </details>
                        @endif
                    </div>
                </article>
            @empty
                <div class="reviews-empty"><span class="material-symbols-outlined" aria-hidden="true">forum</span><h3>{{ __('ui.no_service_reviews') }}</h3><p>{{ __('ui.first_service_review') }}</p></div>
            @endforelse
        </div>
        @if($posts->hasPages())<div class="reviews-pagination" data-lazy-pagination="community-reviews">{{ $posts->links() }}</div>@endif
    </section>
</main>
@endsection
@push('scripts')
<script>
(() => {
    const input = document.querySelector('[data-review-photo-input]');
    const feedback = document.querySelector('[data-review-photo-feedback]');
    const preview = document.querySelector('[data-review-photo-preview]');
    if (!input || !feedback || !preview) return;

    let previewUrl = null;
    input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        preview.replaceChildren();
        preview.hidden = true;
        feedback.textContent = @json(__('ui.review_photo_help'));
        if (!file) return;

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
            feedback.textContent = @json(__('ui.review_photo_invalid'));
            input.value = '';
            return;
        }

        previewUrl = URL.createObjectURL(file);
        const image = document.createElement('img');
        image.src = previewUrl;
        image.alt = '';
        const name = document.createElement('span');
        name.textContent = file.name;
        preview.append(image, name);
        preview.hidden = false;
        feedback.textContent = '';
    });
})();
</script>
@endpush
