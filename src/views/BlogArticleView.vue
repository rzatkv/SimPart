<template>
  <section class="section container">
    <article v-if="post" class="article">
      <a class="back-link" :href="link('/blog')">بازگشت به وبلاگ</a>
      <span class="blog-cat">{{ post.category }}</span>
      <h1>{{ post.title }}</h1>
      <time :datetime="post.date">{{ post.date }}</time>
      <p v-for="(para, i) in post.body" :key="i" class="article-body">{{ para }}</p>
    </article>

    <div v-else class="not-found">
      <h1>این مطلب پیدا نشد</h1>
      <p>ممکن است آدرس اشتباه باشد یا مطلب حذف شده باشد.</p>
      <a class="back-btn" :href="link('/blog')">بازگشت به وبلاگ</a>
    </div>

    <div v-if="related.length" class="related">
      <h2>مطالب مرتبط</h2>
      <div class="related-grid">
        <article v-for="item in related" :key="item.id" class="related-card">
          <span class="blog-cat">{{ item.category }}</span>
          <h3>{{ item.title }}</h3>
          <p>{{ item.excerpt }}</p>
          <a class="read-more" :href="link(`/blog/${item.slug}`)">ادامه مطلب</a>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue'
import { BLOG_POSTS, blogBySlug } from '../data/store.js'
import { link } from '../router.js'

const props = defineProps({
  params: { type: Object, default: () => ({}) },
})

const post = computed(() => blogBySlug(props.params.slug))

const related = computed(() => {
  if (!post.value) return []
  const others = BLOG_POSTS.filter((p) => p.slug !== post.value.slug)
  const sameCat = others.filter((p) => p.category === post.value.category)
  const otherCat = others.filter((p) => p.category !== post.value.category)
  return [...sameCat, ...otherCat].slice(0, 2)
})
</script>

<style scoped>
.article {
  max-width: 780px;
  margin-inline: auto;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 28px;
}

.back-link {
  display: inline-block;
  color: var(--accent-a);
  font-weight: 700;
  font-size: 14px;
  text-decoration: none;
  margin-bottom: 16px;
}

.back-link:hover {
  text-decoration: underline;
}

.blog-cat {
  display: inline-block;
  background: var(--rond-teal);
  color: #fff;
  font-size: 12px;
  font-weight: 700;
  border-radius: 999px;
  padding: 4px 12px;
  margin-inline-start: 8px;
}

.article h1 {
  margin: 14px 0 6px;
  font-size: 24px;
  line-height: 1.8;
  color: var(--text);
}

.article time {
  display: block;
  color: var(--muted);
  font-size: 13px;
  margin-bottom: 18px;
}

.article-body {
  color: var(--text);
  font-size: 15px;
  line-height: 2.1;
  margin: 0 0 14px;
}

.not-found {
  max-width: 560px;
  margin-inline: auto;
  text-align: center;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 40px 24px;
}

.not-found h1 {
  margin: 0 0 8px;
  font-size: 22px;
  color: var(--text);
}

.not-found p {
  color: var(--muted);
  margin: 0 0 20px;
}

.back-btn {
  display: inline-block;
  background: var(--accent-grad);
  color: #fff;
  font-weight: 700;
  border-radius: 12px;
  padding: 10px 22px;
  text-decoration: none;
}

.related {
  max-width: 780px;
  margin: 32px auto 0;
}

.related h2 {
  font-size: 19px;
  color: var(--text);
  margin: 0 0 14px;
}

.related-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.related-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 18px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.related-card .blog-cat {
  align-self: flex-start;
  margin-inline-start: 0;
}

.related-card h3 {
  margin: 0;
  font-size: 16px;
  line-height: 1.8;
  color: var(--text);
}

.related-card p {
  margin: 0;
  color: var(--muted);
  font-size: 14px;
  line-height: 1.9;
  flex: 1;
}

.read-more {
  color: var(--accent-a);
  font-weight: 700;
  font-size: 14px;
  text-decoration: none;
}

.read-more:hover {
  text-decoration: underline;
}

@media (max-width: 560px) {
  .article {
    padding: 20px 16px;
  }

  .article h1 {
    font-size: 20px;
  }

  .related-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
