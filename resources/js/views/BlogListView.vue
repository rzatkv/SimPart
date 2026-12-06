<template>
  <section class="section container">
    <div class="section-head">
      <h2>اخبار و <span class="grad">وبلاگ</span></h2>
      <p>راهنمای خرید، آموزش و خبرهای سیم‌کارت و گوشی</p>
    </div>

    <div class="chips" role="group" aria-label="دسته‌بندی مطالب">
      <button
        v-for="cat in categories"
        :key="cat"
        type="button"
        class="chip"
        :class="{ active: activeCat === cat }"
        @click="activeCat = cat"
      >
        {{ cat }}
      </button>
    </div>

    <div class="blog-grid">
      <article v-for="post in filteredPosts" :key="post.id" class="blog-card">
        <span class="blog-cat">{{ post.category }}</span>
        <h3>{{ post.title }}</h3>
        <p class="blog-excerpt">{{ post.excerpt }}</p>
        <div class="blog-foot">
          <time :datetime="post.date">{{ post.date }}</time>
          <a class="read-more" :href="link(`/blog/${post.slug}`)">ادامه مطلب</a>
        </div>
      </article>
    </div>

    <p v-if="filteredPosts.length === 0" class="empty">در این دسته هنوز مطلبی ثبت نشده است.</p>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'
import { BLOG_POSTS } from '../data/store.js'
import { link } from '../router.js'

const categories = computed(() => ['همه', ...new Set(BLOG_POSTS.map((p) => p.category))])
const activeCat = ref('همه')

const filteredPosts = computed(() =>
  activeCat.value === 'همه'
    ? BLOG_POSTS
    : BLOG_POSTS.filter((p) => p.category === activeCat.value),
)
</script>

<style scoped>
.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin: 18px 0 22px;
}

.chip {
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  border-radius: 999px;
  padding: 8px 16px;
  font-size: 14px;
  transition: background 0.15s, color 0.15s, border-color 0.15s;
}

.chip:hover {
  border-color: var(--accent-a);
}

.chip.active {
  background: var(--accent-grad);
  border-color: transparent;
  color: #fff;
  font-weight: 700;
}

.blog-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.blog-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 0;
}

.blog-cat {
  align-self: flex-start;
  background: var(--rond-teal);
  color: #fff;
  font-size: 12px;
  font-weight: 700;
  border-radius: 999px;
  padding: 4px 12px;
}

.blog-card h3 {
  margin: 0;
  font-size: 17px;
  line-height: 1.8;
  color: var(--text);
}

.blog-excerpt {
  margin: 0;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.9;
  flex: 1;
}

.blog-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  border-top: 1px solid var(--border);
  padding-top: 12px;
  margin-top: 4px;
}

.blog-foot time {
  color: var(--muted);
  font-size: 13px;
}

.read-more {
  color: var(--accent-a);
  font-weight: 700;
  font-size: 14px;
  text-decoration: none;
  white-space: nowrap;
}

.read-more:hover {
  text-decoration: underline;
}

.empty {
  color: var(--muted);
  text-align: center;
  padding: 32px 0;
}

@media (max-width: 900px) {
  .blog-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 560px) {
  .blog-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
