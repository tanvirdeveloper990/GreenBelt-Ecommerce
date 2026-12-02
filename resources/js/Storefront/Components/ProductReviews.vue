<script setup>
import { Link, useForm, usePage } from "@inertiajs/vue3";
import { Star } from "@lucide/vue";
import { computed } from "vue";

const props = defineProps({
    productId: { type: Number, required: true },
    reviews: { type: Object, required: true },
    summary: { type: Object, required: true },
    canReview: { type: Boolean, default: false },
    ownReviewStatus: { type: Boolean, default: null },
});

const page = usePage();
const signedIn = computed(() => Boolean(page.props.auth?.user));
const form = useForm({ star: 5, description: "" });

function submit() {
    form.post(`/product/${props.productId}/reviews`, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="product-reviews-heading" class="text-xl font-bold text-ink">Customer reviews</h2>
            <p v-if="summary.count" class="flex items-center gap-1.5 text-sm text-brand-dark">
                <Star :size="17" fill="currentColor" aria-hidden="true" />
                <strong>{{ summary.average.toFixed(1) }} out of 5</strong>
                <span>({{ summary.count }} {{ summary.count === 1 ? "review" : "reviews" }})</span>
            </p>
        </div>

        <ul v-if="reviews.data.length" class="mt-4 divide-y divide-stone">
            <li v-for="review in reviews.data" :key="review.id" class="py-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="break-words text-sm font-bold text-ink">{{ review.name }}</h3>
                    <span class="flex gap-0.5 text-brand-dark" role="img" :aria-label="`${review.star} out of 5 stars`">
                        <Star v-for="n in 5" :key="n" :size="15" :fill="n <= review.star ? 'currentColor' : 'none'" aria-hidden="true" />
                    </span>
                </div>
                <p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed text-ink">{{ review.description }}</p>
            </li>
        </ul>
        <p v-else class="mt-3 text-sm text-muted">No reviews yet.</p>

        <nav v-if="reviews.prev_page_url || reviews.next_page_url" class="mb-4 flex flex-wrap gap-4 text-sm font-semibold text-brand-dark" aria-label="Review pages">
            <Link v-if="reviews.prev_page_url" :href="reviews.prev_page_url">Previous reviews</Link>
            <Link v-if="reviews.next_page_url" :href="reviews.next_page_url">Next reviews</Link>
        </nav>

        <div class="mt-4 rounded-lg bg-[#F8F8FA] p-4">
            <p v-if="ownReviewStatus !== null" class="text-sm text-ink">
                {{ ownReviewStatus ? "You have already reviewed this product." : "Your review is awaiting approval." }}
            </p>
            <div v-else-if="!canReview" class="grid gap-3">
                <p class="text-sm text-ink">
                    {{ signedIn ? "Switch to a customer account to write a review." : "Sign in or create a customer account to write a review." }}
                </p>
                <div v-if="!signedIn" class="flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-brand-dark">
                    <Link :href="`/login?review_product=${productId}`" class="underline">Sign in</Link>
                    <Link :href="`/register?review_product=${productId}`" class="underline">Create account</Link>
                </div>
                <div v-else class="flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-brand-dark">
                    <Link href="/logout" method="post" as="button" :data="{ review_product: productId, review_auth: 'login' }" class="underline">
                        Sign out and sign in as a customer
                    </Link>
                    <Link href="/logout" method="post" as="button" :data="{ review_product: productId, review_auth: 'register' }" class="underline">
                        Sign out and create a customer account
                    </Link>
                </div>
            </div>
            <form v-else class="grid gap-3" @submit.prevent="submit">
                <h3 class="text-base font-bold text-ink">Write a review</h3>
                <label for="product-review-rating" class="text-sm font-semibold text-ink">Rating</label>
                <select id="product-review-rating" v-model.number="form.star" class="w-fit rounded-md border border-stone bg-white px-3 py-2 text-sm">
                    <option v-for="n in 5" :key="n" :value="n">{{ n }} out of 5 stars</option>
                </select>
                <p v-if="form.errors.star" role="alert" class="text-sm text-brand-dark">{{ form.errors.star }}</p>
                <label for="product-review-description" class="text-sm font-semibold text-ink">Your experience</label>
                <textarea id="product-review-description" v-model.trim="form.description" required minlength="10" maxlength="3000" rows="4"
                    class="w-full rounded-md border border-stone bg-white p-3 text-sm" placeholder="What was your experience with this product?"></textarea>
                <p v-if="form.errors.description" role="alert" class="text-sm text-brand-dark">{{ form.errors.description }}</p>
                <button type="submit" class="store-buy-button w-fit px-4" :disabled="form.processing">Submit review</button>
            </form>
        </div>
    </div>
</template>
